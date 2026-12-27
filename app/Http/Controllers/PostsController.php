<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PostsController extends Controller
{
    /**
     * Alamat Web Service (LumenServiceApp), diatur di file .env
     */
    private function serviceUrl()
    {
        return rtrim(env('SERVICE_URL', 'http://localhost:8000'), '/');
    }

    /**
     * Membuat request ke Web Service menggunakan cURL.
     * Return: status code, hasil JSON (array), dan pesan error cURL (kalau ada).
     */
    private function sendRequest($method, $path, $headers = [], $data = null)
    {
        // Initiate curl
        $ch = curl_init();
        // Will return the response, if false it print the response
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        // Set the url
        curl_setopt($ch, CURLOPT_URL, $this->serviceUrl() . $path);
        // Set headers
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            // convert to JSON string, karena memakai Content-Type: application/json (raw body)
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        // Execute
        $result = curl_exec($ch);
        $error  = curl_error($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        // Closing
        curl_close($ch);

        return [
            'status' => $status,
            // parse json response from request to be php array
            'body'   => json_decode((string) $result, true),
            'error'  => $error,
        ];
    }

    /**
     * Make request to the Web Service JSON with Get Request.
     * GET /public/posts (tanpa login)
     *
     * @return view(HTML)
     */
    public function getRequestJson(Request $request)
    {
        $headers = ['Accept: application/json'];

        $res = $this->sendRequest('GET', '/public/posts', $headers);

        $results = isset($res['body']['data']) ? $res['body']['data'] : [];
        $error   = null;

        if ($res['error']) {
            $error = 'Tidak bisa terhubung ke Web Service: ' . $res['error'];
        } elseif ($res['status'] !== 200) {
            $error = 'Web Service membalas status ' . $res['status'];
        }

        return view('posts/getRequestJson', ['results' => $results, 'error' => $error]);
    }

    /**
     * Make request to the Web Service JSON with Post Request.
     * 1) POST /auth/login  -> ambil token
     * 2) POST /posts       -> buat post baru (wajib login)
     *
     * @return view(HTML)
     */
    public function postRequestJson(Request $request)
    {
        $jsonHeaders = ['Accept: application/json', 'Content-Type: application/json'];

        // 1) login
        $login = $this->sendRequest('POST', '/auth/login', $jsonHeaders, [
            'email'    => env('SERVICE_EMAIL'),
            'password' => env('SERVICE_PASSWORD'),
        ]);

        if ($login['error']) {
            return view('posts/postRequestJson', [
                'result' => null,
                'error'  => 'Tidak bisa terhubung ke Web Service: ' . $login['error'],
            ]);
        }

        $token = isset($login['body']['token']) ? $login['body']['token'] : null;

        if (!$token) {
            return view('posts/postRequestJson', [
                'result' => null,
                'error'  => 'Login ke Web Service gagal (status ' . $login['status'] . '). Cek SERVICE_EMAIL dan SERVICE_PASSWORD di file .env',
            ]);
        }

        // 2) create post (user_id diambil Web Service dari token)
        $data = array(
            "title"   => "Ini adalah Title",
            "content" => "Ini adalah Content",
            "status"  => "published",
        );

        $headers = array_merge($jsonHeaders, ['Authorization: Bearer ' . $token]);

        $res = $this->sendRequest('POST', '/posts', $headers, $data);

        $error = null;
        if ($res['error']) {
            $error = 'Tidak bisa terhubung ke Web Service: ' . $res['error'];
        } elseif ($res['status'] !== 200) {
            $error = 'Web Service membalas status ' . $res['status'] . ': ' . json_encode($res['body']);
        }

        return view('posts/postRequestJson', [
            'result' => $error ? null : $res['body'],
            'error'  => $error,
        ]);
    }

    /**
     * Login ke Web Service lalu membuat post baru (POST /posts).
     * Return: ['result' => data post, 'error' => pesan, 'errors' => error validasi per field]
     */
    private function createPostViaService(array $data)
    {
        $jsonHeaders = ['Accept: application/json', 'Content-Type: application/json'];

        // 1) login
        $login = $this->sendRequest('POST', '/auth/login', $jsonHeaders, [
            'email'    => env('SERVICE_EMAIL'),
            'password' => env('SERVICE_PASSWORD'),
        ]);

        if ($login['error']) {
            return ['result' => null, 'errors' => [], 'error' => 'Tidak bisa terhubung ke Web Service: ' . $login['error']];
        }

        $token = isset($login['body']['token']) ? $login['body']['token'] : null;

        if (!$token) {
            return ['result' => null, 'errors' => [], 'error' => 'Login ke Web Service gagal (status ' . $login['status'] . '). Cek SERVICE_EMAIL dan SERVICE_PASSWORD di file .env'];
        }

        // 2) create post
        $headers = array_merge($jsonHeaders, ['Authorization: Bearer ' . $token]);
        $res = $this->sendRequest('POST', '/posts', $headers, $data);

        if ($res['error']) {
            return ['result' => null, 'errors' => [], 'error' => 'Tidak bisa terhubung ke Web Service: ' . $res['error']];
        }

        if ($res['status'] === 400 && is_array($res['body'])) {
            // error validasi dari Web Service
            return ['result' => null, 'errors' => $res['body'], 'error' => 'Data belum valid, periksa isian di bawah.'];
        }

        if ($res['status'] !== 200) {
            return ['result' => null, 'errors' => [], 'error' => 'Web Service membalas status ' . $res['status'] . ': ' . json_encode($res['body'])];
        }

        return ['result' => $res['body'], 'errors' => [], 'error' => null];
    }

    /**
     * GET /posts/create  -> menampilkan form input post
     */
    public function create(Request $request)
    {
        return view('posts/createPost', ['old' => [], 'errors' => [], 'error' => null]);
    }

    /**
     * POST /posts/create -> kirim isi form ke Web Service
     */
    public function store(Request $request)
    {
        $data = [
            'title'   => (string) $request->input('title'),
            'content' => (string) $request->input('content'),
            'status'  => (string) $request->input('status'),
        ];

        $res = $this->createPostViaService($data);

        if ($res['result']) {
            // berhasil -> tampilkan detail post yang baru dibuat
            return view('posts/postRequestJson', ['result' => $res['result'], 'error' => null]);
        }

        // gagal -> tampilkan form lagi dengan isian lama dan pesan error
        return view('posts/createPost', ['old' => $data, 'errors' => $res['errors'], 'error' => $res['error']]);
    }

    /* ==================== WEB SERVICE XML ==================== */

    /**
     * GET /public/posts dengan Accept: application/xml
     */
    public function getRequestXml(Request $request)
    {
        $res = $this->sendXmlRequest('GET', '/public/posts', ['Accept: application/xml']);

        return view('posts/getRequestXml', ['results' => $res['posts'], 'error' => $res['error']]);
    }

    /**
     * POST /posts dengan body XML (data contoh)
     */
    public function postRequestXml(Request $request)
    {
        $res = $this->createPostViaXml([
            'title'   => 'Ini adalah Title',
            'content' => 'Ini adalah Content',
            'status'  => 'published',
        ]);

        return view('posts/postRequestXml', ['result' => $res['result'], 'error' => $res['error']]);
    }

    public function createXml(Request $request)
    {
        return view('posts/createPost', ['old' => [], 'errors' => [], 'error' => null, 'format' => 'xml']);
    }

    public function storeXml(Request $request)
    {
        $data = [
            'title'   => (string) $request->input('title'),
            'content' => (string) $request->input('content'),
            'status'  => (string) $request->input('status'),
        ];

        $res = $this->createPostViaXml($data);

        if ($res['result']) {
            return view('posts/postRequestXml', ['result' => $res['result'], 'error' => null]);
        }

        return view('posts/createPost', ['old' => $data, 'errors' => $res['errors'], 'error' => $res['error'], 'format' => 'xml']);
    }

    /**
     * Login (JSON) untuk ambil token, lalu kirim post baru dalam bentuk XML.
     */
    private function createPostViaXml(array $data)
    {
        $login = $this->sendRequest('POST', '/auth/login', ['Accept: application/json', 'Content-Type: application/json'], [
            'email'    => env('SERVICE_EMAIL'),
            'password' => env('SERVICE_PASSWORD'),
        ]);

        $token = isset($login['body']['token']) ? $login['body']['token'] : null;

        if (!$token) {
            $pesan = $login['error'] ?: 'status ' . $login['status'] . ', cek SERVICE_EMAIL dan SERVICE_PASSWORD di file .env';
            return ['result' => null, 'errors' => [], 'error' => 'Login ke Web Service gagal: ' . $pesan];
        }

        // array PHP -> XML
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><post/>');
        foreach ($data as $key => $value) {
            $xml->{$key} = $value; // karakter seperti & dan < otomatis di-escape
        }

        $res = $this->sendXmlRequest('POST', '/posts', [
            'Accept: application/xml',
            'Content-Type: application/xml',
            'Authorization: Bearer ' . $token,
        ], $xml->asXML());

        $result = isset($res['posts'][0]) ? $res['posts'][0] : null;

        return ['result' => $result, 'errors' => $res['errors'], 'error' => $res['error']];
    }

    /**
     * Request cURL untuk XML, hasilnya sudah diubah menjadi array post.
     */
    private function sendXmlRequest($method, $path, $headers, $body = null)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_URL, $this->serviceUrl() . $path);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $result    = curl_exec($ch);
        $curlError = curl_error($ch);
        $status    = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $out = ['posts' => [], 'errors' => [], 'error' => null];

        if ($curlError) {
            $out['error'] = 'Tidak bisa terhubung ke Web Service: ' . $curlError;
            return $out;
        }

        // parse XML tanpa memunculkan warning kalau respons bukan XML
        libxml_use_internal_errors(true);
        $parsed = simplexml_load_string((string) $result);
        libxml_clear_errors();

        if ($status === 400) {
            // error validasi, bisa berupa XML atau JSON
            $errors = json_decode((string) $result, true);
            if (!is_array($errors) && $parsed !== false) {
                $errors = [];
                foreach ($parsed->children() as $field) {
                    $errors[$field->getName()] = trim(strip_tags($field->asXML()));
                }
            }
            $out['errors'] = is_array($errors) ? $errors : [];
            $out['error']  = 'Data belum valid, periksa isian.';
        } elseif ($status !== 200 && $status !== 201) {
            $out['error'] = 'Web Service membalas status ' . $status;
        } elseif ($parsed === false) {
            $out['error'] = 'Respons bukan XML. Pastikan LumenServiceApp mendukung Accept: application/xml.';
        } else {
            // ambil semua elemen yang punya <id> dan <title>, apa pun nama pembungkusnya
            foreach ($parsed->xpath('//*[id and title]') as $item) {
                $post = [];
                foreach (['id', 'user_id', 'title', 'content', 'status', 'created_at', 'updated_at'] as $key) {
                    $post[$key] = (string) $item->{$key};
                }
                $out['posts'][] = $post;
            }
        }

        return $out;
    }
}

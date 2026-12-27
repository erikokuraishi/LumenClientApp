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
}

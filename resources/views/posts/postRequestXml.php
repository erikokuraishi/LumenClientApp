<?php $e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }; ?>
<html>
  <head>
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/css/bootstrap.min.css" />
  </head>
  <body>
    <div class="container">
      <h1>List Post</h1>
      <?php if (!empty($error)) { ?>
        <div class="alert alert-danger"><?php echo $e($error); ?></div>
      <?php } ?>
      <?php if (!empty($result)) { ?>
      <table class="table table-striped">
        <tbody>
          <tr>
            <td>ID</td>
            <td><?php echo $e($result['id']); ?></td>
          </tr>
          <tr>
            <td>User ID</td>
            <td><?php echo $e($result['user_id']); ?></td>
          </tr>
          <tr>
            <td>Title</td>
            <td><?php echo $e($result['title']); ?></td>
          </tr>
          <tr>
            <td>Content</td>
            <td><?php echo $e($result['content']); ?></td>
          </tr>
          <tr>
            <td>Status</td>
            <td><?php echo $e($result['status']); ?></td>
          </tr>
          <tr>
            <td>Created At</td>
            <td><?php echo $e($result['created_at']); ?></td>
          </tr>
          <tr>
            <td>Updated At</td>
            <td><?php echo $e($result['updated_at']); ?></td>
          </tr>
        </tbody>
      </table>
      <?php } ?>
      <a href="/posts/create-xml" class="btn btn-primary">Tambah Post Lagi</a>
      <a href="/posts/get-request-xml" class="btn btn-secondary">Lihat List Post</a>
    </div>
  </body>
</html>

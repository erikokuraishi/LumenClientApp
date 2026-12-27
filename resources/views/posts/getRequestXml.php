<?php $e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }; ?>
<html>
  <head>
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/css/bootstrap.min.css" />
  </head>
  <body>
    <div class="container">
      <h1>List Post</h1>
      <p><a href="/posts/create-xml" class="btn btn-primary">Tambah Post</a></p>
      <?php if (!empty($error)) { ?>
        <div class="alert alert-danger"><?php echo $e($error); ?></div>
      <?php } ?>
      <table class="table table-striped">
        <thead class="thead-dark">
          <tr>
            <th>ID</th>
            <th>User ID</th>
            <th>Title</th>
            <th>Status</th>
            <th>Content</th>
            <th>Created At</th>
            <th>Updated At</th>
          </tr>
        </thead>
        <tbody>
          <?php
            foreach ($results as $result) {
              echo "<tr>";
              echo "<td>" . $e($result['id']) . "</td>";
              echo "<td>" . $e($result['user_id']) . "</td>";
              echo "<td>" . $e($result['title']) . "</td>";
              echo "<td>" . $e($result['status']) . "</td>";
              echo "<td>" . $e($result['content']) . "</td>";
              echo "<td>" . $e($result['created_at']) . "</td>";
              echo "<td>" . $e($result['updated_at']) . "</td>";
              echo "</tr>";
            }
          ?>
        </tbody>
      </table>
    </div>
  </body>
</html>

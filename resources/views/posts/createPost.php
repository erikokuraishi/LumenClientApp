<?php
  $e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
  $val = function ($k) use ($old, $e) { return isset($old[$k]) ? $e($old[$k]) : ''; };
  $fieldErrors = function ($k) use ($errors, $e) {
    if (empty($errors[$k])) { return ''; }
    $msgs = is_array($errors[$k]) ? $errors[$k] : [$errors[$k]];
    $out = '';
    foreach ($msgs as $m) { $out .= '<div class="text-danger small">' . $e($m) . '</div>'; }
    return $out;
  };
  $format = isset($format) ? $format : 'json';
  $action = $format === 'xml' ? '/posts/create-xml' : '/posts/create';
  $status = isset($old['status']) ? $old['status'] : 'published';
?>
<html>
  <head>
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/css/bootstrap.min.css" />
  </head>
  <body>
    <div class="container">
      <h1>Tambah Post</h1>
      <?php if (!empty($error)) { ?>
        <div class="alert alert-danger"><?php echo $e($error); ?></div>
      <?php } ?>
      <form method="POST" action="<?php echo $action; ?>">
        <div class="form-group">
          <label for="title">Title</label>
          <input type="text" class="form-control" id="title" name="title" value="<?php echo $val('title'); ?>" required minlength="5" />
          <?php echo $fieldErrors('title'); ?>
        </div>
        <div class="form-group">
          <label for="content">Content</label>
          <textarea class="form-control" id="content" name="content" rows="5" required minlength="10"><?php echo $val('content'); ?></textarea>
          <?php echo $fieldErrors('content'); ?>
        </div>
        <div class="form-group">
          <label for="status">Status</label>
          <select class="form-control" id="status" name="status">
            <option value="published" <?php echo $status === 'published' ? 'selected' : ''; ?>>published</option>
            <option value="draft" <?php echo $status === 'draft' ? 'selected' : ''; ?>>draft</option>
          </select>
          <?php echo $fieldErrors('status'); ?>
        </div>
        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="/posts/get-request-<?php echo $format; ?>" class="btn btn-secondary">Lihat List Post</a>
      </form>
    </div>
  </body>
</html>

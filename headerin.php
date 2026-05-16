<?php include_once __DIR__ . '/includes/session_helper.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>ZHOOMiGO</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

html, body {
  margin: 0;
  padding: 0;
}

/* ===== HEADER ===== */
.app-header {
  background: #1f3b5b;
  color: #fff;
  height: 60px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 20px;
  box-sizing: border-box;
}

/* Logo section */
.logo-box {
  display: flex;
  align-items: center;
  gap: 10px;
}

.logo-box img {
  height: 38px;
  width: auto;
}

.logo-box span {
  font-size: 20px;
  font-weight: 600;
  letter-spacing: 1px;
}

/* Back button */
.back-btn {
  background: transparent;
  border: 1px solid #fff;
  color: #fff;
  padding: 6px 14px;
  font-size: 14px;
  border-radius: 4px;
  cursor: pointer;
}

.back-btn:hover {
  background: #fff;
  color: #1f3b5b;
}

/* Page layout (important for footer) */
.page-wrapper {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.page-content {
  flex: 1;
}
</style>
</head>

<body>

<div class="page-wrapper">

<header class="app-header">

  <!-- Logo + Company Name -->
  <div class="logo-box">
    <img src="img/logo.png" alt="ZHOOMiGO Logo">
    <span>ZHOOMiGO</span>
  </div>

  <!-- Back Button -->
  <button class="back-btn" onclick="goBack()">← Back</button>

</header>

<div class="page-content">

<script>
function goBack() {
  if (document.referrer) {
    window.history.back();
  } else {
    window.location.href = 'dashboard.php';
  }
}
</script>

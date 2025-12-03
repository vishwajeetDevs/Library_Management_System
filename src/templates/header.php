<!DOCTYPE html>
<!-- HTML5 doctype declaration -->
<html lang="en">
<!-- Head section with meta tags and styles -->
<head>
    <!-- Character encoding for proper text display -->
    <meta charset="UTF-8">
    <!-- Responsive viewport for mobile devices -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Cache control meta tags to prevent browser caching -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <!-- Page title -->
    <title>Library Management System</title>
    <!-- Tailwind CSS framework from CDN for styling -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<!-- Body with gray background and full height -->
<body class="bg-gray-100 min-h-screen">
    <!-- Flex container for sidebar and main content layout -->
    <div class="flex">
        <!-- Sidebar container with fixed width and dark background -->
        <div class="w-64 bg-gray-800 text-white min-h-screen">
            <!-- Sidebar navigation will be included here -->
            <?php include 'sidebar.php'; ?>
        </div>
        <!-- Main content area that takes remaining space -->
        <div class="flex-1 p-8">
            <!-- Main page content goes here -->

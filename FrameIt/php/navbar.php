<?php
error_reporting(0);
ini_set('display_errors', 0);

session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}
?>
<div class="top-bar">
<h1><a href="/frameit/gallery.html" class="brand-link">FrameIt</a></h1>
    <div class="top-buttons">

        
        <div class="user-search-wrapper">
            <input type="text" id="userSearch" placeholder="🔍 Caută utilizator...">
            <div id="userSearchResults" class="user-search-dropdown" style="display: none;"></div>
        </div>
        <div style="position: relative;">
  <a href="/frameit/php/follow_requests.php" class="cereri-btn" id="follow-requests-link">
    <span class="icon">👥</span> Cereri de urmărire
    <span id="cereri-count" class="badge" style="display: none;">0</span>
  </a>
</div>






        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="/frameit/php/profile.php?id=<?php echo $_SESSION['user_id']; ?>" class="profile-btn">👤 Profil</a>
        <?php endif; ?>
        <a href="/frameit/gallery.html" class="gallery-btn">🏠 Galerie</a>
        <a href="/frameit/upload.html" class="upload-btn">📤 Încarcă imagine</a>
        <a href="/frameit/php/logout.php" class="logout-btn">🔴 Logout</a>
        

    </div>
</div>

<script>
$(document).ready(function () {
    $("#userSearch").on("input", function () {
        let query = $(this).val().trim();
        if (query.length > 0) {
            $.get("/frameit/php/search_users.php", { q: query }, function (data) {
                $("#userSearchResults").html(data).fadeIn();
            });
        } else {
            $("#userSearchResults").fadeOut();
        }
    });

    $(document).on("click", function (e) {
        if (!$(e.target).closest('.user-search-wrapper').length) {
            $("#userSearchResults").fadeOut();
        }
    });
});





function updateFollowRequestCount() {
    $.get("get_follow_request_count.php", function (data) {
        if (data.count > 0) {
            $("#cereri-count").text(data.count).show();
        } else {
            $("#cereri-count").hide();
        }
    }, "json");
}

$(document).ready(function () {
    updateFollowRequestCount();
    setInterval(updateFollowRequestCount, 15000); 
});






</script>

<?php
session_start();
require "config.php";

$logged_in_user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($user_id <= 0) {
    die("ID utilizator invalid.");
}

$user_sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($user_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();

if ($user_result->num_rows == 0) {
    die("Utilizatorul nu există.");
}
$user = $user_result->fetch_assoc();

$profile_picture = !empty($user['profile_picture']) && file_exists("../" . $user['profile_picture']) 
    ? $user['profile_picture'] 
    : "resources/avatar.png";

    $can_view_gallery = false;

    
    if ($user_id == $logged_in_user_id || $user['is_private'] == 0) {
        $can_view_gallery = true;
    } else {
        
        $check_follow = $conn->prepare("SELECT is_approved FROM follows WHERE follower_id = ? AND following_id = ?");
        $check_follow->bind_param("ii", $logged_in_user_id, $user_id);
        $check_follow->execute();
        $result = $check_follow->get_result();
    
        if ($result && $row = $result->fetch_assoc()) {
            if ($row['is_approved'] == 1) {
                $can_view_gallery = true;
            }
        }
    
        $check_follow->close();
    }
    
?>

<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil - <?php echo htmlspecialchars($user['username']); ?></title>
    <link rel="stylesheet" href="../styles.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

<?php include("../php/navbar.php"); ?>

<div class="gallery-container">
    <div class="profile-header">
        <div class="profile-image">
            <img src="/frameit/<?php echo htmlspecialchars($profile_picture); ?>?t=<?php echo time(); ?>" 
                 alt="Poza profil" 
                 class="profile-pic"
                 <?php if ($user_id == $logged_in_user_id): ?> onclick="openProfilePopup()" <?php endif; ?> >
        </div>
        <div class="profile-info">
            <h2><?php echo htmlspecialchars($user['username']); ?></h2>
            <p><?php echo !empty($user['bio']) ? htmlspecialchars($user['bio']) : "Nu există o descriere."; ?></p>

            <?php if ($user_id !== $logged_in_user_id): ?>
                <div id="follow-button-container">
                    <?php include "follow_button.php"; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($can_view_gallery): ?>
    <div class="filters-wrapper">
        <label for="tagFilter">🔖</label>
        <select id="tagFilter">
            <option value="">Toate tag-urile</option>
        </select>

        <label for="sortOrder">📊</label>
        <select id="sortOrder">
            <option value="recent">Cele mai noi</option>
            <option value="oldest">Cele mai vechi</option>
            <option value="likes">Cele mai apreciate</option>
            <option value="comments">Cele mai comentate</option>
        </select>

        <input type="text" id="searchInput" placeholder="🔍 Caută în imagini...">
    </div>
    <div class="gallery" id="gallery"></div>
    <?php else: ?>
        <p style="text-align:center; margin-top: 40px; font-size: 18px;">🔒 Acest profil este privat.</p>
    <?php endif; ?>
</div>

<script>
function loadTags(userId) {
    $.get("fetch_tags.php", { user_id: userId }, function (data) {
        $("#tagFilter").append(data);
    });
}

function loadUserGallery(userId, tag = '', sort = 'recent', search = '') {
    $.get("fetch_images.php", {
        galleryType: "private",
        id: userId,
        tag: tag,
        sort: sort,
        search: search
    }, function(data) {
        $("#gallery").html(data);
    });
}

function reloadGallery(userId) {
    const tag = $("#tagFilter").val();
    const sort = $("#sortOrder").val();
    const search = $("#searchInput").val();
    loadUserGallery(userId, tag, sort, search);
}

function toggleFollow(profileId) {
    fetch("follow_action.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "profile_id=" + profileId
    })
    .then(res => res.text())
    .then(html => {
        document.getElementById("follow-button-container").innerHTML = html;
    })
    .catch(err => {
        console.error("Eroare la follow/unfollow:", err);
    });
}

$(document).ready(function () {
    const userId = <?php echo $user_id; ?>;
    <?php if ($can_view_gallery): ?>
        loadTags(userId);
        reloadGallery(userId);

        $("#tagFilter, #sortOrder").on("change", function () {
            reloadGallery(userId);
        });

        $("#searchInput").on("keyup", function () {
            reloadGallery(userId);
        });
    <?php endif; ?>
});
</script>



<?php if ($user_id == $logged_in_user_id): ?>

<div id="profile-popup" class="popup-overlay">
    <div class="popup-content">
        <h3>Schimbă poza de profil</h3>
        <form id="upload-form" enctype="multipart/form-data">
            <input type="file" name="profile_picture" id="profile-input" hidden>
            <button type="button" onclick="document.getElementById('profile-input').click()">📤 Încarcă poză</button>
        </form>
        <form id="remove-form">
            <button type="button" onclick="removeProfilePicture()">❌ Elimină poza</button>
        </form>
        <button onclick="openDescriptionPopup()">📝 Schimbă descrierea</button>

        <button type="button" id="privacy-btn" class="profile-btn">🔒 Fă profilul privat</button>

        <button onclick="closeProfilePopup()">Anulează</button>
    </div>
</div>


    
    <div id="description-popup" class="popup-overlay">
        <div class="popup-content">
            <h3>Schimbă descrierea</h3>
            <textarea id="new-description" placeholder="Introdu noua descriere..."></textarea>
            <button onclick="saveDescription()">Salvează</button>
            <button onclick="closeDescriptionPopup()">Anulează</button>
        </div>
    </div>

    <script>
    
    function openProfilePopup() {
        $("#profile-popup").fadeIn();
    }

    
    function closeProfilePopup() {
        $("#profile-popup").fadeOut();
    }

    
    document.getElementById("profile-input").addEventListener("change", function () {
        let formData = new FormData();
        formData.append("profile_picture", this.files[0]);

        fetch("../php/upload_profile_picture.php", {
            method: "POST",
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === "success") {
                $(".profile-pic").attr("src", data.image);
                closeProfilePopup();
            } else {
                alert("Eroare: " + data.message);
            }
        })
        .catch(error => console.error("Eroare:", error));
    });

    
    function removeProfilePicture() {
        fetch("../php/remove_profile_picture.php", { method: "POST" })
            .then(response => response.json())
            .then(data => {
                if (data.status === "success") {
                    $(".profile-pic").attr("src", data.image);
                    closeProfilePopup();
                }
            })
            .catch(error => console.error("Eroare:", error));
    }

    function openDescriptionPopup() {
        $("#description-popup").fadeIn();
    }

    function closeDescriptionPopup() {
        $("#description-popup").fadeOut();
    }

    function saveDescription() {
        let newDescription = $("#new-description").val().trim();
        if (newDescription === "") {
            alert("Descrierea nu poate fi goală!");
            return;
        }

        $.post("../php/update_description.php", { description: newDescription }, function(response) {
            if (response.status === "success") {
                $(".profile-info p").text(newDescription);
                closeDescriptionPopup();
            } else {
                alert("Eroare: " + response.message);
            }
        }, "json");
    }

    
    $(document).mouseup(function(event) {
        let popup = $(".popup-content");
        let overlay = $(".popup-overlay");

        if (!popup.is(event.target) && popup.has(event.target).length === 0) {
            overlay.fadeOut();
        }
    });

    $(document).ready(function () {
    const $btn = $("#privacy-btn");

    fetch("../php/get_privacy_status.php")
        .then(res => res.json())
        .then(data => {
            console.log("Status primit:", data); 
            if (data.status === "success") {
                const isPrivate = parseInt(data.is_private) === 1;
                $btn.text(isPrivate ? "🔓 Fă profilul public" : "🔒 Fă profilul privat");
                $btn.data("private", isPrivate ? 1 : 0); 
            } else {
                console.warn("Eroare răspuns:", data.message);
            }
        }).catch(err => {
            console.error("Eroare fetch:", err);
        });

    $btn.on("click", function () {
        const current = parseInt($btn.data("private")) || 0;
        const newStatus = current === 1 ? 0 : 1;

        $.post("../php/update_privacy.php", { is_private: newStatus }, function (res) {
            if (res.status === "success") {
                $btn.text(newStatus === 1 ? "🔓 Fă profilul public" : "🔒 Fă profilul privat");
                $btn.data("private", newStatus);
            } else {
                alert("Eroare la actualizare.");
            }
        }, "json");
    });
});

    </script>
    
<?php endif; ?>


<script>
    const followerId = <?php echo $logged_in_user_id; ?>;
    const followingId = <?php echo $user_id; ?>;
    let initialUpdatedAt = null;
    let initialStatus = null;

    
    $.get("check_follow_status.php", {
        follower_id: followerId,
        following_id: followingId
    }, function (data) {
        if (data && data.status) {
            initialStatus = data.status;
            initialUpdatedAt = data.updated_at;
        }
    }, "json");

    setInterval(function () {
        $.get("check_follow_status.php", {
            follower_id: followerId,
            following_id: followingId
        }, function (data) {
            if (!data || typeof data.status === "undefined") return;

            
            if (
                ["approved", "rejected", "none"].includes(data.status) &&
                (data.status !== initialStatus || data.updated_at !== initialUpdatedAt)
            ) {
                location.reload();
            }
        }, "json");
    }, 10000);
</script>








</body>
</html>

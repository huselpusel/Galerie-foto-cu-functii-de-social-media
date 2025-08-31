<?php
session_start();
require "config.php";

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$image_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$sql = "SELECT * FROM images WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $image_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $image_path = "../uploads/" . htmlspecialchars($row["image_path"]);
    $name = htmlspecialchars($row["name"]);
    $description = htmlspecialchars($row["description"]);
    $tags = htmlspecialchars($row["tags"]);
    $owner_id = $row["user_id"];

    
    $like_sql = "SELECT COUNT(*) FROM likes WHERE image_id = ?";
    $like_stmt = $conn->prepare($like_sql);
    $like_stmt->bind_param("i", $image_id);
    $like_stmt->execute();
    $like_stmt->bind_result($like_count);
    $like_stmt->fetch();
    $like_stmt->close();

    
    $user_liked = false;
    if ($user_id) {
        $check_like_sql = "SELECT COUNT(*) FROM likes WHERE image_id = ? AND user_id = ?";
        $check_like_stmt = $conn->prepare($check_like_sql);
        $check_like_stmt->bind_param("ii", $image_id, $user_id);
        $check_like_stmt->execute();
        $check_like_stmt->bind_result($already_liked);
        $check_like_stmt->fetch();
        $check_like_stmt->close();

        if ($already_liked > 0) {
            $user_liked = true;
        }
    }
} else {
    exit("<p>Imaginea nu a fost găsită.</p>");
}

$stmt->close();
$conn->close();


$galleryType = isset($_GET['galleryType']) ? $_GET['galleryType'] : 'public';
$back_link = "../gallery.html?galleryType=" . $galleryType;
?>

<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $name; ?> - FrameIt</title>
    <link rel="stylesheet" href="../styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <style>
    .heart-animation {
        position: absolute;
        font-size: 80px;
        color: red;
        opacity: 0;
        animation: heartFade 1.5s ease-out forwards;
        transform: translate(-50%, -50%);
    }

    @keyframes heartFade {
        0% { opacity: 1; transform: scale(0.5) translate(-50%, -50%); }
        50% { opacity: 1; transform: scale(1.2) translate(-50%, -50%); }
        100% { opacity: 0; transform: scale(1.5) translate(-50%, -50%); }
    }

    .like-container {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 20px;
        cursor: pointer;
        margin-top: 10px;
    }

    .fa-heart {
        font-size: 28px;
        color: rgba(255, 255, 255, 0.5); 
        transition: color 0.3s ease-in-out;
    }

    .fa-heart.liked {
        color: red; 
    }
    </style>


</head>
<body>

   
    <?php include("../php/navbar.php");
 ?> 

    <div class="image-page-container">
        
        <div class="image-section" style="position: relative;">
    <img id="image" src="<?php echo $image_path; ?>" alt="Imagine" ondblclick="doubleTapLike(<?php echo $image_id; ?>)">
    <div id="heart-overlay" class="heart-animation" style="display: none;">❤️</div>
</div>



        
        <div class="comment-section">
        <div class="image-header">
    <h2><?php echo $name; ?></h2>
    <?php if ($user_id == $owner_id): ?>
        <div class="image-options">
            <button class="options-btn" onclick="openImagePopup()">⋮</button>
        </div>
    <?php endif; ?>
</div>

            <h3>Descriere:</h3>
            <p><?php echo $description; ?></p>
            <h3>Tag-uri:</h3>
            <p><?php echo $tags; ?></p>

            
            <?php if ($user_id): ?>
                <div class="like-section" onclick="toggleLike(<?php echo $image_id; ?>)">
    <i id="like-icon" class="fa fa-heart <?php echo $user_liked ? 'liked' : ''; ?>"></i>
    <span id="like-count"><?php echo $like_count; ?></span> aprecieri
</div>


            <?php endif; ?>

            
            <?php if ($user_id): ?>
                <h3>Adaugă un comentariu:</h3>
                <textarea id="comment" class="comment-box" placeholder="Scrie un comentariu..."></textarea>
                <button class="comment-button" onclick="addComment(<?php echo $image_id; ?>)">Trimite</button>
                <h3>Comentarii:</h3>
                <div class="comments-list"   id="comments"> <p>Încărcare comentarii...</p></div> 
            <?php endif; ?>

            

            
            <a href="<?php echo $back_link; ?>" class="back-btn">Înapoi la galerie</a>
        </div>
    </div>

    <script>
        function toggleLike(image_id) {
            $.post("../php/like.php", { image_id: image_id }, function(response) {
                if (response.success) {
                    $("#like-count").text(response.likes);
                    $("#like-btn").toggleClass("liked", response.liked);
                } else {
                    alert(response.message);
                }
            }, "json");
        }

        function addComment(image_id) {
            var comment = $("#comment").val();
            if (comment.trim() === "") return;

            $.post("../php/add_comment.php", { image_id: image_id, comment: comment }, function(response) {
                loadComments(image_id);
                $("#comment").val("");
            });
        }

        function loadComments(image_id) {
            $.get("../php/fetch_comments.php", { image_id: image_id }, function(data) {
                $("#comments").html(data);
            });
        }

        function deleteComment(comment_id) {
            if (confirm("Sigur vrei să ștergi acest comentariu?")) {
                $.post("../php/delete_comment.php", { comment_id: comment_id }, function(response) {
                    if (response.success) {
                        loadComments(<?php echo $image_id; ?>);
                    } else {
                        alert(response.message);
                    }
                }, "json");
            }
        }

        function editImage(image_id) {
            window.location.href = "../php/edit_image.php?id=" + image_id;
        }

        function deleteImage(image_id) {
            if (confirm("Sigur vrei să ștergi această imagine?")) {
                $.post("../php/delete_image.php", { image_id: image_id }, function(response) {
                    if (response.success) {
                        alert("Imagine ștearsă!");
                        window.location.href = "<?php echo $back_link; ?>";
                    } else {
                        alert(response.message);
                    }
                }, "json");
            }
        }

        $(document).ready(function() {
            loadComments(<?php echo $image_id; ?>);
        });
    </script>

<script>
    function toggleCommentMenu(commentId) {
        $(".options-menu").hide(); 
        $("#menu-" + commentId).toggle(); 
    }

    


   

 

function closeEditPopup() {
    $("#edit-popup").fadeOut();  
}

function saveComment() {
    let commentId = $("#edit-comment-id").val();
    let newComment = $("#edit-comment-text").val().trim();

    if (newComment === "") {
        alert("Comentariul nu poate fi gol!");
        return;
    }

    $.post("../php/edit_comment.php", { comment_id: commentId, comment: newComment }, function (response) {
        if (response.success) {
            loadComments(<?php echo $image_id; ?>);
            closeEditPopup();
        } else {
            alert(response.message);
            console.log(response);
        }
    }, "json")
    .fail(function(xhr) {
        alert("Eroare la actualizarea comentariului. Verifică consola pentru detalii.");
        console.log(xhr.responseText);
    });
}

function saveEditedComment() {
    var commentId = $("#edit-comment-id").val();
    var newComment = $("#edit-comment-text").val().trim();

    if (newComment === "") {
        alert("Comentariul nu poate fi gol.");
        return;
    }

    $.post("../php/edit_comment.php", {
        comment_id: commentId,
        comment: newComment
    }, function(response) {
        if (response.success) {
            $("#edit-comment-popup").fadeOut();
            loadComments(<?php echo $image_id; ?>); 
        } else {
            alert("Eroare la actualizarea comentariului. Verifică consola pentru detalii.");
        }
    }, "json").fail(function(xhr, status, error) {
        console.error("Eroare AJAX:", xhr.responseText);
    });
}




</script>

<script>
        function toggleLike(image_id) {
            $.post("../php/like.php", { image_id: image_id }, function(response) {
                if (response.success) {
                    $("#like-count").text(response.likes);
                    $("#like-btn").toggleClass("liked", response.liked);
                }
            }, "json");
        }

        function doubleTapLike(image_id) {
            var heart = $("#heart-overlay");
            heart.css({ top: "50%", left: "50%", display: "block" });
            
            setTimeout(() => {
                heart.hide();
            }, 1500);

            toggleLike(image_id);
        }
    </script>





<div id="edit-popup" class="popup-overlay">
    <div class="popup-content">
        <h3>Editează comentariul</h3>
        <textarea id="edit-comment-text"></textarea>
        <input type="hidden" id="edit-comment-id">
        <button onclick="saveComment()">Salvează</button>
        <button onclick="closeEditPopup()">Anulează</button>
    </div>
</div>

<script>
     function toggleLike(image_id) {
            $.post("../php/like.php", { image_id: image_id }, function(response) {
                if (response.success) {
                    $("#like-count").text(response.likes);
                    $("#like-icon").toggleClass("liked", response.liked);
                } else {
                    alert(response.message);
                }
            }, "json");
        }

        function doubleTapLike(image_id) {
            var heart = $("#heart-overlay");
            heart.css({ top: "50%", left: "50%", display: "block" });

            setTimeout(() => {
                heart.hide();
            }, 1500);

            toggleLike(image_id);
        }

        function toggleLike(image_id) {
    let likeIcon = $("#like-icon");
    let likeCount = $("#like-count");
    
    let isLiked = likeIcon.hasClass("liked"); 
    let currentLikes = parseInt(likeCount.text());

    
    if (isLiked) {
        likeIcon.removeClass("liked");
        likeCount.text(currentLikes - 1);
    } else {
        likeIcon.addClass("liked");
        likeCount.text(currentLikes + 1);
    }

    
    $.post("../php/like.php", { image_id: image_id }, function(response) {
        if (!response.success) {
            alert(response.message);
            location.reload(); 
        }
    }, "json");
}

let selectedCommentId = null;
let selectedCommentText = "";


function openCommentPopup(commentId, commentText) {
    selectedCommentId = commentId;
    selectedCommentText = commentText;
    $("#comment-popup").fadeIn();
}


function closeAllPopups() {
    $(".popup-overlay").fadeOut();
}


function openEditPopup() {
    closeAllPopups();
    $("#edit-comment-text").val(selectedCommentText);
    $("#edit-comment-id").val(selectedCommentId);
    $("#edit-popup").fadeIn();
}


function deleteComment(commentId) {
    if (!commentId) {
        console.log("❌ Error: commentId is NULL!");
        return;
    }

    console.log("Sending AJAX request to delete comment:", commentId);
    console.log("Comentariu de șters:", commentId);

    $.ajax({
        url: "../php/delete_comment.php",
        type: "POST",
        data: { comment_id: commentId },
        dataType: "json",
        success: function (response) {
            console.log("Server response:", response);

            if (response.success) {
                $("#comment-" + commentId).fadeOut(300, function () {
                    $(this).remove();
                });
                closeAllPopups();
            } else {
                alert("Eroare: " + response.message);
            }
        },
        error: function () {
            console.log("❌ AJAX request failed!");
            alert("Eroare la comunicarea cu serverul.");
        }
    });
}


function confirmDeleteComment() {
    closeAllPopups();
    $("#delete-popup").fadeIn();

    console.log("Confirm delete pressed, commentId:", selectedCommentId); 

    
    $("#confirm-delete").off("click").on("click", function () {
        console.log("Deleting commentId:", selectedCommentId); 
        deleteComment(selectedCommentId);
    });
}


$(document).ready(function () {
    $(document).on("click", "#edit-comment-btn", openEditPopup);
    $(document).on("click", "#delete-comment-btn", confirmDeleteComment);
});


$(document).click(function (event) {
    let target = $(event.target);
    if (!target.closest(".popup-content").length && !target.hasClass("options-btn")) {
        closeAllPopups();
    }
});


function showPopup(popupId) {
    let popup = document.getElementById(popupId);
    if (!popup) {
        console.error(`⚠️ Popup inexistent: ${popupId}`);
        return;
    }

    popup.style.display = "flex"; 
    popup.style.opacity = "0"; 

    let opacity = 0;
    let fadeIn = setInterval(() => {
        if (opacity >= 1) {
            clearInterval(fadeIn);
        } else {
            opacity += 0.1;
            popup.style.opacity = opacity;
        }
    }, 30); 
}


function hidePopup(popupId) {
    let popup = document.getElementById(popupId);
    if (!popup) {
        console.error(`⚠️ Popup inexistent: ${popupId}`);
        return;
    }

    let opacity = 1;
    let fadeOut = setInterval(() => {
        if (opacity <= 0) {
            clearInterval(fadeOut);
            popup.style.display = "none"; 
        } else {
            opacity -= 0.1;
            popup.style.opacity = opacity;
        }
    }, 30); 
}


function openImagePopup() {
    showPopup("image-popup");
}


function closeImagePopup() {
    hidePopup("image-popup");
}


function confirmDeleteImage(image_id) {
    closeImagePopup(); 
    showPopup("delete-image-popup");
}


function closeDeletePopup() {
    hidePopup("delete-image-popup");
}


function showCustomAlert(message) {
    let alertPopup = document.getElementById("custom-alert-popup");
    let alertMessage = document.getElementById("custom-alert-message");

    alertMessage.innerText = message;
    alertPopup.style.display = "flex";

    
    setTimeout(() => {
        alertPopup.style.opacity = "1";
    }, 10);

    
    setTimeout(() => {
        closeCustomAlert();
    }, 2000);
}


function closeCustomAlert() {
    let alertPopup = document.getElementById("custom-alert-popup");

    alertPopup.style.opacity = "0"; 
    setTimeout(() => {
        alertPopup.style.display = "none"; 
    }, 300);
}


function deleteImage(image_id) {
    fetch("../php/delete_image.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "image_id=" + image_id
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeDeletePopup(); 
            showCustomAlert("✅ Imagine ștearsă!"); 

            setTimeout(() => {
                window.location.href = "../gallery.html"; 
            }, 2000);
        } else {
            showCustomAlert("⚠️ Eroare: " + data.message);
        }
    });
}






</script>


<div id="comment-popup" class="popup-overlay">
    <div class="popup-content">
        <h3>Opțiuni comentariu</h3>
        <button id="edit-comment-btn">✏️ Editează</button>
        <button id="delete-comment-btn">🗑️ Șterge</button>
        <button onclick="closeAllPopups()">Anulează</button>
    </div>
</div>



<div id="delete-popup" class="popup-overlay">
    <div class="popup-content">
        <p>Sigur vrei să ștergi acest comentariu?</p>
        <button id="confirm-delete">Da</button>
        <button onclick="closeAllPopups()">Anulează</button>
    </div>
</div>



<div id="edit-popup" class="popup-overlay">
    <div class="popup-content">
        <h3>Editează comentariul</h3>
        <textarea id="edit-comment-text"></textarea>
        <input type="hidden" id="edit-comment-id">
        <button id="save-edit">Salvează</button>
        <button onclick="closeAllPopups()">Anulează</button>
    </div>
</div>



<div id="image-popup" class="popup-overlay">
    <div class="popup-content">
        <h3>Opțiuni imagine</h3>
        <button onclick="editImage(<?php echo $image_id; ?>)">✏️ Editează</button>
        <button onclick="confirmDeleteImage(<?php echo $image_id; ?>)">🗑️ Șterge</button>
        <button onclick="closeImagePopup()">Anulează</button>
    </div>
</div>


<div id="delete-image-popup" class="popup-overlay">
    <div class="popup-content warning">
        <h3>Confirmare ștergere</h3>
        <p>Sigur vrei să ștergi această imagine?</p>
        <button onclick="deleteImage(<?php echo $image_id; ?>)">✅ Da</button>
        <button onclick="closeDeletePopup()">❌ Anulează</button>
    </div>
</div>


<div id="custom-alert-popup" class="popup-overlay">
    <div class="popup-content">
        <h3>Notificare</h3>
        <p id="custom-alert-message">Acțiune completă!</p>
        <button class="popup-btn" onclick="closeCustomAlert()">OK</button>
    </div>
</div>





</body>
</html>

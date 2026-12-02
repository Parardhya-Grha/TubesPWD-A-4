document.addEventListener("click", function (e) {
  var btn = e.target.closest ? e.target.closest(".password-toggle") : null;
  if (!btn) {
    return;
  }

  e.preventDefault();
  var wrap = btn.parentNode;
  var input = wrap ? wrap.querySelector("input") : null;
  if (!input) {
    return;
  }

  if (input.type === "password") {
    input.type = "text";
    btn.classList.add("is-visible");
    btn.setAttribute("title", "Sembunyikan password");
  } else {
    input.type = "password";
    btn.classList.remove("is-visible");
    btn.setAttribute("title", "Tampilkan password");
  }
});

document.addEventListener("DOMContentLoaded", function () {
  var rentalSelect = document.getElementById("return-rental-select");
  if (rentalSelect) {
    rentalSelect.addEventListener("change", function () {
      window.location.href = "profile.php?tab=pengembalian&id_rental=" + encodeURIComponent(rentalSelect.value);
    });
  }

  var modal = document.getElementById("avatar-modal");
  var openBtn = document.getElementById("open-avatar-modal");
  var closeBtn = document.getElementById("close-avatar-modal");
  var choiceInput = document.getElementById("avatar-choice-input");
  var choiceInitials = document.getElementById("choice-initials");
  var choicePhoto = document.getElementById("choice-photo");
  var fileInput = document.getElementById("avatar-file-input");
  var fileLabel = document.getElementById("avatar-file-name");

  if (fileInput) {
    fileInput.setAttribute("accept", ".jpg,.jpeg,.png,image/jpeg,image/png");
  }

  if (openBtn && modal) {
    openBtn.addEventListener("click", function () {
      modal.classList.add("is-open");
    });
  }

  if (closeBtn && modal) {
    closeBtn.addEventListener("click", function () {
      modal.classList.remove("is-open");
    });
  }

  if (choiceInitials && choicePhoto && choiceInput) {
    choiceInitials.addEventListener("click", function () {
      choiceInitials.classList.add("is-selected");
      choicePhoto.classList.remove("is-selected");
      choiceInput.value = "initials";
    });

    choicePhoto.addEventListener("click", function () {
      choicePhoto.classList.add("is-selected");
      choiceInitials.classList.remove("is-selected");
      choiceInput.value = "photo";
    });
  }

  if (fileInput && fileLabel) {
    fileInput.addEventListener("change", function () {
      if (fileInput.files && fileInput.files.length > 0) {
        fileLabel.textContent = "File dipilih: " + fileInput.files[0].name;
        if (choicePhoto && choiceInitials && choiceInput) {
          choicePhoto.classList.add("is-selected");
          choiceInitials.classList.remove("is-selected");
          choiceInput.value = "photo";
        }
      } else {
        fileLabel.textContent = "Belum ada file dipilih";
      }
    });
  }
});
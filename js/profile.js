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
  // 1. Dropdown pilih kode transaksi pengembalian (Customer)
  var rentalSelect = document.getElementById("return-rental-select");
  if (rentalSelect) {
    rentalSelect.addEventListener("change", function () {
      window.location.href = "profile.php?tab=pengembalian&id_rental=" + encodeURIComponent(rentalSelect.value);
    });
  }

  // 2. Modal foto profil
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

  // 3. Preview nama file foto produk saat tambah / edit produk
  var prodImgInput = document.getElementById("prod-image-input");
  var prodImgName = document.getElementById("prod-image-name");
  if (prodImgInput) {
    prodImgInput.setAttribute("accept", ".jpg,.jpeg,.png,.svg,image/jpeg,image/png,image/svg+xml");
    if (prodImgName) {
      prodImgInput.addEventListener("change", function () {
        if (prodImgInput.files && prodImgInput.files.length > 0) {
          prodImgName.textContent = "File dipilih: " + prodImgInput.files[0].name;
        }
      });
    }
  }

  // Placeholder XHTML-strict untuk input varian baru di halaman Edit Produk
  var newVarWarna = document.getElementById("edit-new-var-warna");
  var newVarStok = document.getElementById("edit-new-var-stok");
  if (newVarWarna) {
    newVarWarna.setAttribute("placeholder", "+ Tambah warna baru (opsional)");
  }
  if (newVarStok) {
    newVarStok.setAttribute("placeholder", "0");
  }

  // 4. Filter Kategori Instan & Live Search As-You-Type pada Produk Admin
  var adminFilterForm = document.getElementById("admin-stock-filter-form");
  var adminCatSelect = document.getElementById("admin-stock-cat-select");
  var adminSearchInput = document.getElementById("admin-stock-search-input");
  var liveEmptyBox = document.getElementById("admin-stock-live-empty");

  if (adminSearchInput) {
    adminSearchInput.setAttribute("placeholder", "Cari nama produk atau brand...");
  }

  function updateStockTabLinks(selectedCat, query) {
    var tabLinks = document.querySelectorAll(".stock-filter-tabs a");
    for (var j = 0; j < tabLinks.length; j++) {
      var link = tabLinks[j];
      var url = new URL(link.href, window.location.origin);
      url.searchParams.set("tab", "produk");

      if (selectedCat !== "") {
        url.searchParams.set("cat", selectedCat);
      } else {
        url.searchParams.delete("cat");
      }

      if (query !== "") {
        url.searchParams.set("q", query);
      } else {
        url.searchParams.delete("q");
      }

      link.setAttribute("href", url.pathname.split("/").pop() + "?" + url.searchParams.toString());
    }
  }

  function filterAdminProductsLive() {
    var selectedCat = adminCatSelect ? adminCatSelect.value : "";
    var query = adminSearchInput ? adminSearchInput.value.toLowerCase().trim() : "";

    updateStockTabLinks(selectedCat, query);

    if (window.history && window.history.replaceState) {
      var params = new URLSearchParams(window.location.search);
      params.set("tab", "produk");
      if (selectedCat !== "") {
        params.set("cat", selectedCat);
      } else {
        params.delete("cat");
      }
      if (query !== "") {
        params.set("q", query);
      } else {
        params.delete("q");
      }
      window.history.replaceState(null, "", "profile.php?" + params.toString());
    }

    var rows = document.querySelectorAll(".stock-table__row");
    if (!rows || rows.length === 0) {
      return;
    }

    var visibleCount = 0;
    for (var i = 0; i < rows.length; i++) {
      var row = rows[i];
      var rowCat = row.getAttribute("data-cat") || "";
      var rowText = row.getAttribute("data-name") || row.textContent.toLowerCase();

      var catMatch = (selectedCat === "" || rowCat === selectedCat);
      var textMatch = (query === "" || rowText.indexOf(query) !== -1);

      if (catMatch && textMatch) {
        row.style.display = "";
        visibleCount++;
      } else {
        row.style.display = "none";
      }
    }

    if (liveEmptyBox) {
      if (visibleCount === 0) {
        liveEmptyBox.classList.remove("is-hidden");
      } else {
        liveEmptyBox.classList.add("is-hidden");
      }
    }
  }

  if (adminCatSelect) {
    adminCatSelect.addEventListener("change", function () {
      filterAdminProductsLive();
    });
  }

  if (adminSearchInput) {
    adminSearchInput.addEventListener("input", function () {
      filterAdminProductsLive();
    });
  }

  if (adminFilterForm) {
    adminFilterForm.addEventListener("submit", function (e) {
      e.preventDefault();
      filterAdminProductsLive();
    });
  }

  // 5. Konfirmasi Hapus Produk (CRUD Delete)
var deleteForm = document.getElementById("admin-delete-product-form");
var deleteModal = document.getElementById("delete-product-modal");
var cancelDeleteBtn = document.getElementById("cancel-delete-modal");
var confirmDeleteBtn = document.getElementById("confirm-delete-modal");

if (deleteForm && deleteModal) {
  deleteForm.addEventListener("submit", function (e) {
    e.preventDefault();
    deleteModal.classList.add("is-open");
  });

  if (cancelDeleteBtn) {
    cancelDeleteBtn.addEventListener("click", function () {
      deleteModal.classList.remove("is-open");
    });
  }

  if (confirmDeleteBtn) {
    confirmDeleteBtn.addEventListener("click", function () {
      deleteForm.submit();
    });
  }

  deleteModal.addEventListener("click", function (e) {
    if (e.target === deleteModal) {
      deleteModal.classList.remove("is-open");
    }
  });
}

  var retFilterForm = document.getElementById("ret-filter-form");
  var retDateInput = document.getElementById("ret-date-input");
  var retSearchInput = document.getElementById("ret-search-input");

  if (retDateInput && retFilterForm) {
    retDateInput.addEventListener("change", function () {
      retFilterForm.submit();
    });
  }

  if (retSearchInput) {
    retSearchInput.addEventListener("input", function () {
      var q = retSearchInput.value.toLowerCase().trim();
      var cards = document.querySelectorAll(".ret-card");
      for (var i = 0; i < cards.length; i++) {
        var hay = cards[i].getAttribute("data-search") || cards[i].textContent.toLowerCase();
        cards[i].style.display = (q === "" || hay.indexOf(q) !== -1) ? "" : "none";
      }
    });
  }

  var showMoreBtns = document.querySelectorAll(".ret-show-more-btn");
  for (var m = 0; m < showMoreBtns.length; m++) {
    showMoreBtns[m].addEventListener("click", function () {
      var btn = this;
      var card = btn.closest(".ret-card");
      if (!card) {
        return;
      }
      var extras = card.querySelectorAll(".ret-item-row--extra");
      var isExpanded = btn.getAttribute("data-expanded") === "1";

      for (var k = 0; k < extras.length; k++) {
        if (isExpanded) {
          extras[k].classList.add("is-hidden");
        } else {
          extras[k].classList.remove("is-hidden");
        }
      }

      if (isExpanded) {
        btn.setAttribute("data-expanded", "0");
        btn.innerHTML = btn.getAttribute("data-more-label");
      } else {
        btn.setAttribute("data-expanded", "1");
        btn.innerHTML = btn.getAttribute("data-less-label");
      }
    });
  }
});
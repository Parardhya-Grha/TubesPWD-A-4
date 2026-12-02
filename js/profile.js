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
  if (deleteForm) {
    deleteForm.addEventListener("submit", function (e) {
      if (!window.confirm("Yakin ingin menghapus produk ini secara permanen dari katalog?")) {
        e.preventDefault();
      }
    });
  }
});
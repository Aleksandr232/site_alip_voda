(function () {
  const ADS_ENABLED = false;
  if (!ADS_ENABLED) {
    return;
  }

  const STORAGE_KEY = "skyclin-ad-modal:" + window.location.pathname;

  if (/^\/admin(?:\/|$)/.test(window.location.pathname)) {
    return;
  }

  window.yaContextCb = window.yaContextCb || [];
  window.APBlackList = window.APBlackList || [
    ".header",
    ".footer",
    ".nav",
    ".burger",
    ".contact__form",
    ".logo",
    "[data-ap-blacklist]",
  ];

  function closeModal(root) {
    document.body.classList.remove("ad-modal-open");
    root.remove();
    try {
      sessionStorage.setItem(STORAGE_KEY, "1");
    } catch (error) {
      // private mode
    }
  }

  function alreadyShown() {
    try {
      return sessionStorage.getItem(STORAGE_KEY) === "1";
    } catch (error) {
      return false;
    }
  }

  function openModal() {
    if (alreadyShown() || document.getElementById("yandex-ad-modal")) {
      return;
    }

    const root = document.createElement("div");
    root.className = "ad-modal";
    root.id = "yandex-ad-modal";
    root.setAttribute("role", "dialog");
    root.setAttribute("aria-modal", "true");
    root.setAttribute("aria-label", "Реклама");
    root.innerHTML = `
      <div class="ad-modal__backdrop" data-ad-close></div>
      <div class="ad-modal__box">
        <button type="button" class="ad-modal__close" data-ad-close aria-label="Закрыть">×</button>
        <p class="ad-modal__label">Реклама</p>
        <div class="yandex-ad yandex-ad--modal">
          <div class="yandex-ad__inner"></div>
        </div>
      </div>
    `;

    document.body.appendChild(root);
    document.body.classList.add("ad-modal-open");

    root.addEventListener("click", (event) => {
      if (event.target.closest("[data-ad-close]")) {
        closeModal(root);
      }
    });

    const onKey = (event) => {
      if (event.key === "Escape") {
        document.removeEventListener("keydown", onKey);
        if (document.getElementById("yandex-ad-modal")) {
          closeModal(root);
        }
      }
    };
    document.addEventListener("keydown", onKey);

    window.setTimeout(() => {
      const inner = root.querySelector(".yandex-ad__inner");
      const filled = inner && inner.childElementCount > 0;
      if (!filled && document.getElementById("yandex-ad-modal")) {
        closeModal(root);
      }
    }, 3000);
  }

  function start() {
    window.setTimeout(openModal, 1600);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", start);
  } else {
    start();
  }
})();

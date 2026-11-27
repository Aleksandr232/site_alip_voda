(function () {
  const counterId = Number(window.SKYCLIN_METRIKA_ID || 114720002);
  window.dataLayer = window.dataLayer || [];

  function reachGoal(name, params) {
    if (!name || typeof ym !== "function") {
      return;
    }

    try {
      ym(counterId, "reachGoal", name, params || {});
    } catch (error) {
      // счётчик ещё не готов — очередь ym() всё равно примет вызов после загрузки
    }
  }

  window.skyclinMetrikaGoal = reachGoal;

  document.addEventListener("click", (event) => {
    const link = event.target.closest("a[href]");
    if (!link) {
      return;
    }

    const href = String(link.getAttribute("href") || "");
    if (href.startsWith("tel:")) {
      reachGoal("phone");
      return;
    }

    if (href.startsWith("mailto:")) {
      reachGoal("email");
    }
  });

  document.querySelectorAll(".contact__form").forEach((form) => {
    form.addEventListener(
      "input",
      () => {
        if (typeof ym === "function") {
          ym(counterId, "notBounce");
        }
      },
      { once: true },
    );
  });
})();

document.addEventListener("DOMContentLoaded", function () {
  const tuerchenCards = document.querySelectorAll(".tuerchen-card");

  tuerchenCards.forEach(card => {
    card.addEventListener("click", function () {
      const postId = this.dataset.postId;
      const status = this.dataset.status;

      if (status !== 'offen') {
        // Nicht klickbar, wenn nicht offen
        return;
      }

      console.log("Türchen Karte wurde geklickt:", postId);

      //Animation - Türchen 
      this.classList.add("tuerchen-pop");

      setTimeout(() => {
        this.classList.remove("tuerchen-pop");
      }, 400);

      // Ajax Request
      fetch(ajax_object.ajax_url, {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: new URLSearchParams({
          action: "get_tuerchen_content",
          post_id: postId
        })
      })
        .then(response => response.text())
        .then(html => {
          const modal = document.querySelector("#modal");
          const modalContent = document.querySelector("#modal-content");

          modalContent.innerHTML = html;

          modalContent.classList.remove("animate-modal-open");

          void modalContent.offsetWidth; // reflow

          modalContent.classList.add("animate-modal-open");

          modal.classList.remove("hidden");
        });
    });
  });
});

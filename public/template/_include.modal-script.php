<script>
    function openModal(i) {
        const el = document.getElementById(i);
        if (!el) return;
        el.classList.replace("hidden", "flex");
        document.body.classList.add("overflow-hidden");
    }

    function closeModal(i) {
        const el = document.getElementById(i);
        if (!el) return;
        el.classList.replace("flex", "hidden");
        window.CustomSelect?.instances.forEach((inst) => inst.close());
        if (!document.querySelector(".modal.flex")) {
            document.body.classList.remove("overflow-hidden");
        }
    }

    addEventListener("keydown", (e) => {
        if (e.key === "Escape") {
            if (
                window.CustomSelect &&
                [...window.CustomSelect.instances].some((inst) => inst.isOpen())
            ) {
                return;
            }
            document
                .querySelectorAll(".modal.flex")
                .forEach((m) => closeModal(m.id));
        }
    });
</script>
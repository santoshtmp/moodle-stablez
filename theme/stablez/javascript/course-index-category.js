document.addEventListener("DOMContentLoaded", () => {
  const categorySelect = document.querySelector(
    'select[name="coursecategory"]',
  );

  if (!categorySelect) {
    return;
  }

  const form = categorySelect.closest("form");

  categorySelect.addEventListener("change", () => {
    form.submit();
  });
});

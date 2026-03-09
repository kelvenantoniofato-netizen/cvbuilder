(() => {
  const uploadForm = document.getElementById('uploadTemplateForm');
  if (uploadForm) {
    uploadForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(uploadForm);
      const res = await fetch('api/upload_template.php', { method: 'POST', body: fd });
      const data = await res.json();
      document.getElementById('uploadFeedback').textContent = data.success ? 'Template enviado com sucesso.' : (data.error || 'Erro');
      if (data.success) location.reload();
    });
    document.querySelectorAll('.delete-template').forEach(btn => {
      btn.addEventListener('click', async () => {
        if (!confirm('Eliminar template?')) return;
        const fd = new FormData();
        fd.append('id', btn.dataset.id);
        fd.append('csrf_token', window.CSRF_TOKEN);
        const res = await fetch('api/delete_template.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) btn.closest('.template-card').remove();
      });
    });
  }

  const cvForm = document.getElementById('cvForm');
  if (cvForm) {
    let parsedCV = null;
    const photoToggle = document.getElementById('withPhoto');
    const photoInput = document.getElementById('photoInput');
    photoToggle.addEventListener('change', () => {
      photoInput.style.display = photoToggle.value === '1' ? 'block' : 'none';
    });

    async function renderPreview() {
      if (!parsedCV) return;
      const fd = new FormData();
      fd.append('csrf_token', window.CSRF_TOKEN);
      fd.append('template_id', document.getElementById('templateSelect').value);
      fd.append('cv_data', JSON.stringify(parsedCV));
      const res = await fetch('preview.php?action=render', { method: 'POST', body: fd });
      document.getElementById('previewFrame').srcdoc = await res.text();
      document.getElementById('exportActions').style.display = 'block';
    }

    cvForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const feedback = document.getElementById('cvFeedback');
      feedback.textContent = 'A processar com IA...';
      const fd = new FormData(cvForm);
      const res = await fetch('api/parse_cv.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.error) {
        feedback.textContent = data.error;
        return;
      }
      parsedCV = data.cv;
      feedback.textContent = 'CV gerado com sucesso.';
      renderPreview();
    });

    document.getElementById('templateSelect').addEventListener('change', renderPreview);

    async function exportFile(action) {
      if (!parsedCV) return;
      const fd = new FormData();
      fd.append('csrf_token', window.CSRF_TOKEN);
      fd.append('template_id', document.getElementById('templateSelect').value);
      fd.append('cv_data', JSON.stringify(parsedCV));
      const res = await fetch(`preview.php?action=${action}`, { method: 'POST', body: fd });
      const blob = await res.blob();
      const link = document.createElement('a');
      link.href = URL.createObjectURL(blob);
      link.download = action === 'pdf' ? 'cv_builder_pro.pdf' : 'cv_builder_pro.docx';
      link.click();
    }

    document.getElementById('downloadPdf').addEventListener('click', () => exportFile('pdf'));
    document.getElementById('downloadDocx').addEventListener('click', () => exportFile('docx'));
    document.getElementById('saveCv').addEventListener('click', async () => {
      if (!parsedCV) return;
      const fd = new FormData();
      fd.append('csrf_token', window.CSRF_TOKEN);
      fd.append('template_id', document.getElementById('templateSelect').value);
      fd.append('cv_data', JSON.stringify(parsedCV));
      const res = await fetch('api/save_cv.php', { method: 'POST', body: fd });
      const data = await res.json();
      alert(data.success ? 'CV guardado #' + data.cv_id : 'Erro ao guardar');
    });
  }
})();

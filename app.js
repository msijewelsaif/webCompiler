function runCode() {
  const html = document.getElementById('htmlCode').value;
  const css = `<style>${document.getElementById('cssCode').value}</style>`;
  const js = `<script>${document.getElementById('jsCode').value}</script>`;

  const frame = document.getElementById('output');
  const doc = frame.contentDocument || frame.contentWindow.document;
  doc.open();
  doc.write(html + css + js);
  doc.close();
}

function fillDownloadFormAndSubmit() {
  document.getElementById('dl_html').value = document.getElementById('htmlCode').value;
  document.getElementById('dl_css').value  = document.getElementById('cssCode').value;
  document.getElementById('dl_js').value   = document.getElementById('jsCode').value;
  document.getElementById('downloadForm').submit();
}

function fillSubmitFormAndSubmit() {
  const title = prompt('Enter assignment title:');
  if (!title) return;
  document.getElementById('sub_title').value = title;
  document.getElementById('sub_html').value = document.getElementById('htmlCode').value;
  document.getElementById('sub_css').value  = document.getElementById('cssCode').value;
  document.getElementById('sub_js').value   = document.getElementById('jsCode').value;
  document.getElementById('submitForm').submit();
}

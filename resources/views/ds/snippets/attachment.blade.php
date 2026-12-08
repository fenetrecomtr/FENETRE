<ul class="ui-attachments">
    <x-ui.attachment name="report.pdf" size="120 KB" removable remove-label="Remove report.pdf" />
    <x-ui.attachment name="scan.png" size="1.4 MB" status="uploading" :progress="60" />
    <x-ui.attachment name="photo.webp" size="2 MB" status="error" message="The file is too large." />
</ul>

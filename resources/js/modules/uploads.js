import * as FilePond from 'filepond';
import 'filepond/dist/filepond.min.css';
import 'filepond-plugin-image-preview/dist/filepond-plugin-image-preview.min.css';
import FilePondPluginImagePreview from 'filepond-plugin-image-preview';
import FilePondPluginFileValidateType from 'filepond-plugin-file-validate-type';
import FilePondPluginFileValidateSize from 'filepond-plugin-file-validate-size';
import { t } from './i18n';

FilePond.registerPlugin(FilePondPluginImagePreview, FilePondPluginFileValidateType, FilePondPluginFileValidateSize);

// <input type="file" data-filepond data-max-size="4MB" accept="image/*,application/pdf" [multiple] [data-max-files="2"]>
// FilePond with storeAsFile, so files are sent with the normal form submit (no separate upload endpoint).
export function initUploads(root = document) {
    root.querySelectorAll('input[type="file"][data-filepond]').forEach((input) => {
        if (input.dataset.filepondBound) {
            return;
        }
        input.dataset.filepondBound = '1';

        FilePond.create(input, {
            storeAsFile: true,
            credits: false,
            allowMultiple: input.multiple,
            maxFiles: input.dataset.maxFiles ? Number(input.dataset.maxFiles) : null,
            maxFileSize: input.dataset.maxSize || null,
            acceptedFileTypes: input.accept ? input.accept.split(',').map((s) => s.trim()) : [],
            imagePreviewHeight: 120,
            labelIdle: `<i class="bi bi-cloud-arrow-up"></i> ${t('Drop files here or')} <span class="filepond--label-action">${t('browse')}</span>`,
            labelFileTypeNotAllowed: t('This file type is not allowed'),
            fileValidateTypeLabelExpectedTypes: t('JPG, PNG, WebP or PDF'),
            labelMaxFileSizeExceeded: t('File is too large'),
            labelMaxFileSize: `${t('Maximum size')}: {filesize}`,
            labelTapToUndo: t('Tap to undo'),
            labelButtonRemoveItem: t('Remove'),
        });
    });
}

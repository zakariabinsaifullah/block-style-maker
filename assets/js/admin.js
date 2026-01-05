jQuery(document).ready(function ($) {
    const $targetBlocks = $('#blsm-target-blocks');
    const $titleInput = $('#title');
    const $generatedSelector = $('#blsm-generated-selector');
    const $savedBlocksInput = $('#blsm-saved-blocks');

    // Populate Blocks
    if (blsmData && blsmData.blocks) {
        let savedBlocks = [];
        try {
            savedBlocks = JSON.parse($savedBlocksInput.val());
        } catch (e) {
            savedBlocks = [];
        }

        blsmData.blocks.forEach(function (block) {
            const option = new Option(block.title + ' (' + block.name + ')', block.name);
            if (savedBlocks.includes(block.name)) {
                option.selected = true;
            }
            $targetBlocks.append(option);
        });

        // Initialize Slim Select
        new SlimSelect({
            select: '#blsm-target-blocks',
            settings: {
                placeholderText: 'Select Blocks',
                searchPlaceholder: 'Search blocks...',
            }
        });
    }

    // Initialize CodeMirror
    let editor;
    if (wp && wp.codeEditor) {
        const editorSettings = $.extend({}, blsmData.codeEditor, {
            lineNumbers: true,
            indentUnit: 4,
            tabSize: 4
        });
        editor = wp.codeEditor.initialize($('#blsm-css-code'), editorSettings).codemirror;
    }

    // Helper to slugify title
    function slugify(text) {
        return text.toString().toLowerCase()
            .replace(/\s+/g, '-')           // Replace spaces with -
            .replace(/[^\w\-]+/g, '')       // Remove all non-word chars
            .replace(/\-\-+/g, '-')         // Replace multiple - with single -
            .replace(/^-+/, '')             // Trim - from start of text
            .replace(/-+$/, '');            // Trim - from end of text
    }

    // Update Selector Helper
    function updateSelector() {
        const title = $titleInput.val();
        // If the post is already saved, the slug might be in the permalink display, 
        // but for simplicity we'll just slugify the title or use a placeholder if empty.
        // A more robust way is to get the actual slug if available, but on new posts it's dynamic.

        let slug = slugify(title);
        if (!slug) slug = 'style-name';

        const selectedBlocks = $targetBlocks.val() || [];
        let selectors = [];

        if (selectedBlocks.length > 0) {
            selectedBlocks.forEach(function (blockName) {
                // Convert core/quote to .wp-block-quote
                // Standard WP block class generation: .wp-block-{name} where / is replaced by -

                // if blockName contains core/ then remove it
                blockName = blockName.replace('core/', '');

                // console.log(blockName);

                let blockClass = '.wp-block-' + blockName.replace('/', '-');
                // selectors.push(blockClass + '.is-style-' + slug);
                if (blockName === 'paragraph') {
                    selectors.push('.is-style-' + slug);
                }
                else if (blockName === 'button') {
                    selectors.push(blockClass + '.is-style-' + slug + ' .wp-block-button__link');
                }
                else {
                    selectors.push(blockClass + '.is-style-' + slug);
                }
            });
        } else {
            selectors.push('.is-style-' + slug);
        }

        $generatedSelector.text(selectors.join(', '));
    }

    $titleInput.on('keyup change', updateSelector);
    $targetBlocks.on('change', updateSelector);

    // Initial update
    updateSelector();

    // Copy to clipboard
    // Copy to clipboard
    $('#blsm-copy-selector').on('click', function (e) {
        e.preventDefault();
        const selectorText = $generatedSelector.text();
        const $successMsg = $('#blsm-copy-success');

        if (!selectorText) return;

        function showSuccess() {
            $successMsg.fadeIn(200).delay(2000).fadeOut(200);
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(selectorText).then(showSuccess).catch(function (err) {
                console.error('Clipboard API failed', err);
                fallbackCopy(selectorText);
            });
        } else {
            fallbackCopy(selectorText);
        }

        function fallbackCopy(text) {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.style.position = 'fixed';
            textarea.style.left = '-9999px';
            document.body.appendChild(textarea);
            textarea.select();

            try {
                document.execCommand('copy');
                showSuccess();
            } catch (err) {
                console.error('Fallback copy failed', err);
                alert('Failed to copy selector. Please copy it manually.');
            }

            document.body.removeChild(textarea);
        }
    });
});

jQuery(document).ready(function ($) {
    const $targetBlocks = $('#bsm-target-blocks');
    const $titleInput = $('#title');
    const $generatedSelector = $('#bsm-generated-selector');
    const $savedBlocksInput = $('#bsm-saved-blocks');

    // Populate Blocks
    if (bsmData && bsmData.blocks) {
        let savedBlocks = [];
        try {
            savedBlocks = JSON.parse($savedBlocksInput.val());
        } catch (e) {
            savedBlocks = [];
        }

        bsmData.blocks.forEach(function (block) {
            const option = new Option(block.title + ' (' + block.name + ')', block.name);
            if (savedBlocks.includes(block.name)) {
                option.selected = true;
            }
            $targetBlocks.append(option);
        });
    }

    // Initialize CodeMirror
    let editor;
    if (wp && wp.codeEditor) {
        const editorSettings = $.extend({}, bsmData.codeEditor, {
            lineNumbers: true,
            indentUnit: 4,
            tabSize: 4
        });
        editor = wp.codeEditor.initialize($('#bsm-css-code'), editorSettings).codemirror;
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
});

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

    // Initialize CodeMirror. Editor options must live under `.codemirror`;
    // WordPress already wires Ctrl-Space autocomplete + line numbers there,
    // so we just switch on CSS linting (off by default).
    let editor;
    if (wp && wp.codeEditor && blsmData.codeEditor) {
        const settings = blsmData.codeEditor;
        settings.codemirror = $.extend({}, settings.codemirror, {
            lineNumbers: true,
            lint: true,
            gutters: ['CodeMirror-lint-markers']
        });
        editor = wp.codeEditor.initialize($('#blsm-css-code'), settings).codemirror;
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

    // Insert a rule skeleton for the given selector into the CSS editor.
    function insertRuleSkeleton(selectorText, focusEditor) {
        if (!selectorText) return;

        // Rule body indented with a tab, cursor lands on the empty middle line.
        const ruleBody = selectorText + ' {\n\t\n}\n';

        if (editor) {
            const doc = editor.getDoc();
            const cursor = doc.getCursor();
            // Start on a fresh line if the cursor isn't already at the line start.
            const before = doc.getLine(cursor.line).slice(0, cursor.ch);
            const prefix = '' === before.trim() ? '' : '\n';

            doc.replaceRange(prefix + ruleBody, cursor);

            // Place the caret on the indented empty line, ready to type.
            const selectorLine = cursor.line + (prefix ? 1 : 0);
            doc.setCursor({ line: selectorLine + 1, ch: 1 });
            if (focusEditor) editor.focus();
        } else {
            // Fallback: append directly to the raw textarea.
            const $textarea = $('#blsm-css-code');
            const current = $textarea.val();
            const sep = current && '\n' !== current.slice(-1) ? '\n' : '';
            $textarea.val(current + sep + ruleBody);
            if (focusEditor) $textarea.focus();
        }
    }

    $('#blsm-insert-selector').on('click', function (e) {
        e.preventDefault();
        insertRuleSkeleton($generatedSelector.text(), true);
    });

    /* ---------------------------------------------------------------------
     * Live preview + advisory scope checking
     * ------------------------------------------------------------------- */

    const i18n = (blsmData && blsmData.i18n) || {};
    const $scopeWarning = $('#blsm-scope-warning');
    const previewFrame = document.getElementById('blsm-preview');

    // Small neutral placeholder so the image block preview has something to show.
    const placeholderImg =
        "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='320' height='180'%3E%3Crect width='100%25' height='100%25' fill='%23dddddd'/%3E%3Ctext x='50%25' y='50%25' fill='%23888' font-family='sans-serif' font-size='16' text-anchor='middle' dominant-baseline='middle'%3EImage%3C/text%3E%3C/svg%3E";

    function getSlug() {
        return slugify($titleInput.val()) || 'style-name';
    }

    function getSelectedBlocks() {
        return $targetBlocks.val() || [];
    }

    function getCssValue() {
        return editor ? editor.getValue() : ($('#blsm-css-code').val() || '');
    }

    function escapeHtml(str) {
        return $('<div>').text(str).html();
    }

    // Representative front-end markup for a block, carrying the is-style class.
    function sampleMarkup(blockName, slug) {
        const cls = 'is-style-' + slug;
        const name = blockName.replace('core/', '');

        switch (name) {
            case 'paragraph':
                return '<p class="' + cls + '">' + escapeHtml(i18n.sampleText || 'Sample text') + '</p>';
            case 'heading':
                return '<h2 class="wp-block-heading ' + cls + '">' + escapeHtml(i18n.sampleHeading || 'Sample Heading') + '</h2>';
            case 'button':
                return '<div class="wp-block-button ' + cls + '"><a class="wp-block-button__link wp-element-button">' + escapeHtml(i18n.sampleButton || 'Button') + '</a></div>';
            case 'quote':
                return '<blockquote class="wp-block-quote ' + cls + '"><p>' + escapeHtml(i18n.sampleQuote || 'Sample quote') + '</p><cite>' + escapeHtml(i18n.sampleCite || '') + '</cite></blockquote>';
            case 'list':
                return '<ul class="wp-block-list ' + cls + '"><li>One</li><li>Two</li><li>Three</li></ul>';
            case 'image':
                return '<figure class="wp-block-image ' + cls + '"><img alt="" src="' + placeholderImg + '"/></figure>';
            case 'group':
                return '<div class="wp-block-group ' + cls + '"><p>' + escapeHtml(i18n.sampleText || 'Sample text') + '</p></div>';
            default:
                // Generic wrapper matching WP's .wp-block-{name} convention.
                const blockClass = 'wp-block-' + name.replace('/', '-');
                return '<div class="' + escapeHtml(blockClass) + ' ' + cls + '">' + escapeHtml(blockName) + '</div>';
        }
    }

    // Build the preview iframe document once; we mutate it live afterwards.
    let previewReady = false;
    function initPreview() {
        if (!previewFrame) return;
        const doc = previewFrame.contentDocument;
        if (!doc) return;

        doc.open();
        doc.write(
            '<!DOCTYPE html><html><head><meta charset="utf-8">' +
            (blsmData.blockLibraryCss ? '<link rel="stylesheet" href="' + blsmData.blockLibraryCss + '">' : '') +
            '<style id="blsm-global">' + (blsmData.globalStyles || '') + '</style>' +
            '<style id="blsm-base">html,body{margin:0}body{padding:16px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;color:#1e1e1e;background:#fff}.blsm-sample{margin:0 0 20px}.blsm-empty{color:#777;font-style:italic}</style>' +
            '<style id="blsm-user"></style>' +
            '</head><body></body></html>'
        );
        doc.close();
        previewReady = true;
    }

    function updatePreview() {
        if (!previewReady) initPreview();
        if (!previewFrame) return;
        const doc = previewFrame.contentDocument;
        if (!doc || !doc.body) return;

        const userStyle = doc.getElementById('blsm-user');
        const slug = getSlug();
        const blocks = getSelectedBlocks();

        if (!blocks.length) {
            doc.body.innerHTML = '<p class="blsm-empty">' + escapeHtml(i18n.previewEmpty || 'Select a block to preview.') + '</p>';
        } else {
            doc.body.innerHTML = blocks.map(function (b) {
                return '<div class="blsm-sample">' + sampleMarkup(b, slug) + '</div>';
            }).join('');
        }

        if (userStyle) {
            // textContent (never innerHTML) so this is CSS, never markup.
            userStyle.textContent = getCssValue();
        }
    }

    // Selectors are "scoped" only when they contain .is-style-{slug}.
    function findUnscoped(css, slug) {
        const out = [];
        if (!css || !css.trim()) return out;

        const token = '.is-style-' + slug;
        const work = css.replace(/\/\*[\s\S]*?\*\//g, ''); // strip comments
        const re = /([^{}]+)\{/g;
        let m;

        while ((m = re.exec(work)) !== null) {
            const candidate = m[1].trim();
            if (!candidate || candidate.charAt(0) === '@') continue; // skip at-rules

            candidate.split(',').forEach(function (sel) {
                sel = sel.trim();
                if (!sel) return;
                if (/^(\d+%|from|to)$/i.test(sel)) return; // skip keyframe steps
                if (sel.indexOf(token) === -1 && out.indexOf(sel) === -1) {
                    out.push(sel);
                }
            });
        }
        return out;
    }

    function updateAdvisory() {
        const unscoped = findUnscoped(getCssValue(), getSlug());
        if (!unscoped.length) {
            $scopeWarning.hide().empty();
            return;
        }
        const list = unscoped.map(function (s) {
            return '<code>' + escapeHtml(s) + '</code>';
        }).join(' ');
        $scopeWarning
            .html('<strong>&#9888; ' + escapeHtml(i18n.unscopedWarning || 'Unscoped selectors:') + '</strong><br>' + list)
            .show();
    }

    // Debounce live updates so typing stays smooth.
    let refreshTimer;
    function scheduleRefresh() {
        clearTimeout(refreshTimer);
        refreshTimer = setTimeout(function () {
            updatePreview();
            updateAdvisory();
        }, 250);
    }

    if (editor) {
        editor.on('change', scheduleRefresh);
    } else {
        $('#blsm-css-code').on('input', scheduleRefresh);
    }
    $titleInput.on('keyup change', scheduleRefresh);
    $targetBlocks.on('change', scheduleRefresh);

    initPreview();
    updatePreview();
    updateAdvisory();
});

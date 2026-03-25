<div class="wrap aisd-wrap">
    <h1><?php esc_html_e('AI Site Designer', 'ai-site-designer'); ?></h1>
    <p><?php esc_html_e('Use AI to generate pages, sections, blocks, text content, or images, then insert into WordPress.', 'ai-site-designer'); ?></p>

    <div class="aisd-grid">
        <div class="aisd-card">
            <label for="aisd-type"><strong><?php esc_html_e('Generate Type', 'ai-site-designer'); ?></strong></label>
            <select id="aisd-type">
                <option value="page"><?php esc_html_e('New Page', 'ai-site-designer'); ?></option>
                <option value="section"><?php esc_html_e('Section for Existing Page', 'ai-site-designer'); ?></option>
                <option value="block"><?php esc_html_e('Block Snippet', 'ai-site-designer'); ?></option>
                <option value="content"><?php esc_html_e('Content Copy', 'ai-site-designer'); ?></option>
                <option value="image"><?php esc_html_e('Image', 'ai-site-designer'); ?></option>
            </select>

            <label for="aisd-target-page"><strong><?php esc_html_e('Target Page ID (for section/block/content)', 'ai-site-designer'); ?></strong></label>
            <input id="aisd-target-page" type="number" min="0" placeholder="0" />

            <label for="aisd-prompt"><strong><?php esc_html_e('Prompt', 'ai-site-designer'); ?></strong></label>
            <textarea id="aisd-prompt" rows="8" placeholder="Describe the page layout, tone, CTA, and style..."></textarea>

            <button class="button button-primary" id="aisd-generate-btn">
                <?php esc_html_e('Generate with AI', 'ai-site-designer'); ?>
            </button>
        </div>

        <div class="aisd-card">
            <h2><?php esc_html_e('Result', 'ai-site-designer'); ?></h2>
            <pre id="aisd-result" aria-live="polite"></pre>
            <p id="aisd-link-wrap" style="display:none;">
                <a id="aisd-edit-link" class="button" href="#" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e('Open in Editor', 'ai-site-designer'); ?>
                </a>
            </p>
        </div>
    </div>
</div>

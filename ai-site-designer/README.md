# AI Site Designer (WordPress Plugin)

AI Site Designer adds an admin panel to generate and edit website content with AI:

- Generate a **new page** draft
- Append **section/block/content** to an existing page
- Generate **image prompts** and get image URLs for insertion

## Install

1. Copy `ai-site-designer` folder to `wp-content/plugins/`.
2. Activate **AI Site Designer** in WordPress Admin > Plugins.
3. Open **AI Site Designer > Settings** and set your OpenAI API key and model.
4. Open **AI Site Designer** menu and generate content.

## Notes

- Generated page content is created in Gutenberg-compatible HTML where possible.
- For section/block/content generation, provide a valid Page ID to append output.
- For production, store API keys securely (environment constants / secrets manager) and override options.

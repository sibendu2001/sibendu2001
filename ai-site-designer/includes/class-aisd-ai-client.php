<?php

if (! defined('ABSPATH')) {
    exit;
}

class AISD_AI_Client
{
    private $api_key;
    private $model;

    public function __construct($api_key, $model)
    {
        $this->api_key = $api_key;
        $this->model = $model;
    }

    public function generate($type, $prompt)
    {
        if ('image' === $type) {
            return $this->generate_image($prompt);
        }

        $system_prompt = $this->build_system_prompt($type);

        $response = wp_remote_post('https://api.openai.com/v1/chat/completions', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type'  => 'application/json',
            ],
            'body'    => wp_json_encode([
                'model' => $this->model,
                'messages' => [
                    [
                        'role'    => 'system',
                        'content' => $system_prompt,
                    ],
                    [
                        'role'    => 'user',
                        'content' => $prompt,
                    ],
                ],
                'temperature' => 0.7,
            ]),
            'timeout' => 45,
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (empty($body['choices'][0]['message']['content'])) {
            return new WP_Error('invalid_ai_response', __('Could not parse AI response.', 'ai-site-designer'));
        }

        $parsed = $this->parse_text_output($body['choices'][0]['message']['content']);

        if (is_wp_error($parsed)) {
            return $parsed;
        }

        return $parsed;
    }

    private function build_system_prompt($type)
    {
        return sprintf(
            'You are an expert WordPress designer and content strategist. Generate %s output in valid JSON with fields: title and content. Use Gutenberg-compatible HTML comments and semantic markup.',
            $type
        );
    }

    private function parse_text_output($content)
    {
        $decoded = json_decode(trim($content), true);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            return new WP_Error('bad_json', __('AI response is not valid JSON. Try refining the prompt.', 'ai-site-designer'));
        }

        if (empty($decoded['title']) || empty($decoded['content'])) {
            return new WP_Error('missing_fields', __('AI response missing title/content fields.', 'ai-site-designer'));
        }

        return [
            'title'   => wp_strip_all_tags($decoded['title']),
            'content' => $decoded['content'],
        ];
    }

    private function generate_image($prompt)
    {
        $response = wp_remote_post('https://api.openai.com/v1/images/generations', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type'  => 'application/json',
            ],
            'body'    => wp_json_encode([
                'model'  => 'gpt-image-1',
                'prompt' => $prompt,
                'size'   => '1536x1024',
            ]),
            'timeout' => 60,
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (empty($body['data'][0]['url'])) {
            return new WP_Error('image_failed', __('Unable to generate image.', 'ai-site-designer'));
        }

        return [
            'image_url' => esc_url_raw($body['data'][0]['url']),
        ];
    }
}

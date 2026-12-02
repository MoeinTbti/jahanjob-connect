<?php
if ( ! defined('ABSPATH') ) {
    exit;
}
?>

<div class="wrap">

<h1>OpenAI Translation Settings</h1>

<form method="post" action="options.php">

    <?php settings_fields('jjc_settings_group'); ?>

    <table class="form-table">

        <tr>

            <th>Enable Translation</th>

            <td>

                <label>

                    <input
                        type="checkbox"
                        name="jjc_translation_enabled"
                        value="1"
                        <?php checked(
                            get_option('jjc_translation_enabled', 0 ),
                            1
                        ); ?>
                    >

                    Automatically translate job descriptions

                </label>

            </td>

        </tr>

        <tr>

            <th>OpenAI API Key</th>

            <td>

                <input
                    type="password"
                    name="jjc_openai_api_key"
                    class="regular-text"
                    value="<?php echo esc_attr(
                        get_option(
                            'jjc_openai_api_key',
                            ''
                            )
                    ); ?>"
                >

            </td>

        </tr>

        <tr>

            <th>Model</th>

            <td>

                <select name="jjc_openai_model">
                    

                    <option
                        value="gpt-5.5"
                        <?php selected(
                            get_option(
                                'jjc_openai_model',
								'gpt-5.5'
							),
                            'gpt-5.5'
                        ); ?>
                    >
                        
                        GPT-5.5
                        
                    </option>

                    <option
                        value="gpt-5.5-mini"
                        <?php selected(
                            get_option(
                                'jjc_openai_model'
                            ),
                            'gpt-5.5-mini'
                        ); ?>
                    >
                        
                        GPT-5.5 Mini
                        
                    </option>

                </select>

            </td>

        </tr>

        <tr>

            <th>Keep Original Description</th>

            <td>

                <label>

                    <input
                        type="checkbox"
                        name="jjc_keep_original_description"
                        value="1"
                        <?php checked(
                            get_option(
                                'jjc_keep_original_description',
                                1
                            ),
                            1
                        ); ?>
                    >

                    Save original description in post meta

                </label>

            </td>

        </tr>

    </table>

    <?php submit_button(); ?>

</form>

</div>
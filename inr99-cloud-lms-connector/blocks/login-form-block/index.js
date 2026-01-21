/**
 * INR99 LMS - Login Form Block
 * 
 * Gutenberg block for displaying login form
 */

const { __ } = wp.i18n;
const { useBlockProps, BlockControls, InspectorControls, ServerSideRender } = wp.blockEditor;
const { PanelBody, TextControl, ToggleControl, SelectControl, ColorPalette } = wp.components;
const { useState } = wp.element;

export default function Edit({ attributes, setAttributes }) {
    const {
        showRegister,
        redirectUrl,
        layout,
        primaryColor,
        showSocialLogin
    } = attributes;

    const blockProps = useBlockProps({
        className: 'inr99-block-login-form',
        style: {
            '--inr99-primary-color': primaryColor
        }
    });

    return (
        <div {...blockProps}>
            <InspectorControls>
                <PanelBody title={__('Form Settings', 'inr99-lms-connector')} initialOpen={true}>
                    <ToggleControl
                        label={__('Show Register Link', 'inr99-lms-connector')}
                        checked={showRegister}
                        onChange={(value) => setAttributes({ showRegister: value })}
                    />
                    
                    <TextControl
                        label={__('Redirect URL', 'inr99-lms-connector')}
                        value={redirectUrl}
                        onChange={(value) => setAttributes({ redirectUrl: value })}
                        help={__('Leave empty to stay on current page', 'inr99-lms-connector')}
                    />
                    
                    <SelectControl
                        label={__('Layout', 'inr99-lms-connector')}
                        value={layout}
                        options={[
                            { label: __('Default', 'inr99-lms-connector'), value: 'default' },
                            { label: __('Minimal', 'inr99-lms-connector'), value: 'minimal' },
                            { label: __('Card', 'inr99-lms-connector'), value: 'card' },
                        ]}
                        onChange={(value) => setAttributes({ layout: value })}
                    />
                </PanelBody>

                <PanelBody title={__('Appearance', 'inr99-lms-connector')} initialOpen={false}>
                    <div className="components-base-control">
                        <label className="components-base-control__label">
                            {__('Primary Color', 'inr99-lms-connector')}
                        </label>
                        <ColorPalette
                            value={primaryColor}
                            onChange={(value) => setAttributes({ primaryColor: value })}
                        />
                    </div>
                    
                    <ToggleControl
                        label={__('Show Social Login', 'inr99-lms-connector')}
                        checked={showSocialLogin}
                        onChange={(value) => setAttributes({ showSocialLogin: value })}
                    />
                </PanelBody>
            </InspectorControls>

            <div className={`inr99-login-preview inr99-layout-${layout}`}>
                <div className="inr99-auth-container">
                    <div className="inr99-auth-header">
                        <div className="inr99-auth-logo">
                            <svg width="48" height="48" viewBox="0 0 48 48" fill="none">
                                <rect width="48" height="48" rx="8" fill={primaryColor}/>
                                <path d="M14 34V14h8l6 10 6-10h8v20h-7v-12l-4 9h-6l-4-9v12h-7z" fill="white"/>
                            </svg>
                        </div>
                        <h2>{__('Welcome Back', 'inr99-lms-connector')}</h2>
                        <p>{__('Login to access your courses', 'inr99-lms-connector')}</p>
                    </div>
                    
                    <form className="inr99-login-form-preview">
                        <div className="inr99-form-group">
                            <label className="inr99-label">{__('Email', 'inr99-lms-connector')}</label>
                            <input type="email" className="inr99-input" placeholder={__('Enter your email', 'inr99-lms-connector')} disabled />
                        </div>
                        
                        <div className="inr99-form-group">
                            <label className="inr99-label">{__('Password', 'inr99-lms-connector')}</label>
                            <input type="password" className="inr99-input" placeholder={__('Enter your password', 'inr99-lms-connector')} disabled />
                        </div>
                        
                        <button type="button" className="inr99-btn inr99-btn-primary" style={{ background: primaryColor }} disabled>
                            {__('Login', 'inr99-lms-connector')}
                        </button>
                    </form>
                    
                    <div className="inr99-auth-footer">
                        <p>
                            {__('Forgot password?', 'inr99-lms-connector')} 
                            <a href="#">{__('Reset here', 'inr99-lms-connector')}</a>
                        </p>
                        {showRegister && (
                            <p style={{ marginTop: '12px' }}>
                                {__('New here?', 'inr99-lms-connector')} 
                                <a href="#">{__('Create account', 'inr99-lms-connector')}</a>
                            </p>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}

export function save({ attributes }) {
    const {
        showRegister,
        redirectUrl,
        layout,
        primaryColor,
        showSocialLogin
    } = attributes;

    const blockProps = useBlockProps.save({
        className: 'inr99-block-login-form',
        style: {
            '--inr99-primary-color': primaryColor
        },
        'data-layout': layout,
        'data-show-register': showRegister,
        'data-redirect': redirectUrl,
        'data-social-login': showSocialLogin
    });

    return (
        <div {...blockProps}>
            <div className="inr99-login-form-placeholder" data-show-register={showRegister}>
                <ServerSideRender
                    block="inr99-lms/login-form"
                    attributes={{
                        showRegister,
                        redirectUrl,
                        layout,
                        primaryColor,
                        showSocialLogin
                    }}
                />
            </div>
        </div>
    );
}

/**
 * INR99 LMS - Certificate Viewer Block
 * 
 * Gutenberg block for displaying certificates
 */

const { __ } = wp.i18n;
const { useBlockProps, BlockControls, InspectorControls, ServerSideRender } = wp.blockEditor;
const { PanelBody, TextControl, ToggleControl, SelectControl, ColorPalette, RangeControl } = wp.components;
const { useState } = wp.element;

export default function Edit({ attributes, setAttributes }) {
    const {
        certificateId,
        displayMode,
        showDownload,
        primaryColor,
        borderRadius
    } = attributes;

    const blockProps = useBlockProps({
        className: 'inr99-block-certificate-viewer',
        style: {
            '--inr99-primary-color': primaryColor,
            '--inr99-border-radius': `${borderRadius}px`
        }
    });

    return (
        <div {...blockProps}>
            <InspectorControls>
                <PanelBody title={__('Certificate Settings', 'inr99-lms-connector')} initialOpen={true}>
                    <TextControl
                        label={__('Certificate ID', 'inr99-lms-connector')}
                        value={certificateId}
                        onChange={(value) => setAttributes({ certificateId: value })}
                        help={__('Enter the certificate ID to display (leave empty for user certificates)', 'inr99-lms-connector')}
                    />
                    
                    <SelectControl
                        label={__('Display Mode', 'inr99-lms-connector')}
                        value={displayMode}
                        options={[
                            { label: __('Preview', 'inr99-lms-connector'), value: 'preview' },
                            { label: __('List', 'inr99-lms-connector'), value: 'list' },
                            { label: __('Featured', 'inr99-lms-connector'), value: 'featured' },
                        ]}
                        onChange={(value) => setAttributes({ displayMode: value })}
                    />
                </PanelBody>

                <PanelBody title={__('Options', 'inr99-lms-connector')} initialOpen={false}>
                    <ToggleControl
                        label={__('Show Download Button', 'inr99-lms-connector')}
                        checked={showDownload}
                        onChange={(value) => setAttributes({ showDownload: value })}
                    />
                </PanelBody>

                <PanelBody title={__('Styling', 'inr99-lms-connector')} initialOpen={false}>
                    <div className="components-base-control">
                        <label className="components-base-control__label">
                            {__('Primary Color', 'inr99-lms-connector')}
                        </label>
                        <ColorPalette
                            value={primaryColor}
                            onChange={(value) => setAttributes({ primaryColor: value })}
                        />
                    </div>
                    
                    <RangeControl
                        label={__('Border Radius', 'inr99-lms-connector')}
                        value={borderRadius}
                        onChange={(value) => setAttributes({ borderRadius: value })}
                        min={0}
                        max={20}
                    />
                </PanelBody>
            </InspectorControls>

            <div className={`inr99-certificate-preview inr99-mode-${displayMode}`}>
                <div className="inr99-certificate-card-preview">
                    <div className="inr99-certificate-preview-image" style={{ borderRadius: `${borderRadius}px` }}>
                        <svg width="120" height="80" viewBox="0 0 120 80" fill="none">
                            <rect width="120" height="80" rx={borderRadius} fill="#f3f4f6"/>
                            <path d="M60 15l5 10h10l-8 7 3 10-8-7-8 7 3-10-8-7h10z" fill={primaryColor}/>
                            <circle cx="60" cy="55" r="15" stroke={primaryColor} stroke-width="2"/>
                            <path d="M55 55l4 4 8-8" stroke={primaryColor} stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div className="inr99-certificate-preview-info">
                        <h4>{__('Certificate of Completion', 'inr99-lms-connector')}</h4>
                        <p>{__('Course Name', 'inr99-lms-connector')}</p>
                        <span className="inr99-certificate-date">{__('January 2025', 'inr99-lms-connector')}</span>
                    </div>
                    {showDownload && (
                        <button className="inr99-btn inr99-btn-sm" style={{ background: primaryColor }}>
                            {__('Download PDF', 'inr99-lms-connector')}
                        </button>
                    )}
                </div>
            </div>
        </div>
    );
}

export function save({ attributes }) {
    const {
        certificateId,
        displayMode,
        showDownload,
        primaryColor,
        borderRadius
    } = attributes;

    const blockProps = useBlockProps.save({
        className: 'inr99-block-certificate-viewer',
        style: {
            '--inr99-primary-color': primaryColor,
            '--inr99-border-radius': `${borderRadius}px`
        },
        'data-mode': displayMode,
        'data-certificate-id': certificateId,
        'data-show-download': showDownload
    });

    return (
        <div {...blockProps}>
            <ServerSideRender
                block="inr99-lms/certificate-viewer"
                attributes={{
                    certificateId,
                    displayMode,
                    showDownload,
                    primaryColor,
                    borderRadius
                }}
            />
        </div>
    );
}

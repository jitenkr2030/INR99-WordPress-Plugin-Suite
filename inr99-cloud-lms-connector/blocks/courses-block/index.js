/**
 * INR99 LMS - Courses Grid Block
 * 
 * Gutenberg block for displaying courses from INR99 Academy
 */

const { __ } = wp.i18n;
const { 
    useBlockProps, 
    BlockControls, 
    InspectorControls,
    InnerBlocks,
    ServerSideRender
} = wp.blockEditor;
const {
    PanelBody,
    SelectControl,
    TextControl,
    ToggleControl,
    RangeControl,
    Button,
    ButtonGroup,
    ColorPalette,
    Flex,
    FlexItem,
    Card,
    CardBody,
    Notice
} = wp.components;
const { useState, useEffect } = wp.element;
const { addFilter } = wp.hooks;

// Register custom icon
const coursesIcon = (
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
        <path d="M4 19.5A2.5 2.5 0 016.5 17H20"/>
        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/>
    </svg>
);

/**
 * Courses Grid Block Edit Component
 */
export default function Edit({ attributes, setAttributes, clientId }) {
    const {
        layout,
        courseSource,
        selectedCourses,
        selectedCategory,
        limit,
        columns,
        showInstructor,
        showPrice,
        showRating,
        cardStyle,
        primaryColor,
        borderRadius
    } = attributes;

    const [courses, setCourses] = useState([]);
    const [categories, setCategories] = useState([]);
    const [isLoading, setIsLoading] = useState(false);

    // Fetch courses and categories
    useEffect(() => {
        async function fetchData() {
            setIsLoading(true);
            try {
                // Fetch courses
                const coursesResponse = await wp.apiFetch({
                    path: '/inr99-lms/v1/courses?limit=100',
                });
                setCourses(coursesResponse || []);

                // Fetch categories
                const categoriesResponse = await wp.apiFetch({
                    path: '/inr99-lms/v1/categories',
                });
                setCategories(categoriesResponse || []);
            } catch (error) {
                console.error('Error fetching data:', error);
            }
            setIsLoading(false);
        }

        fetchData();
    }, []);

    // Update selected courses when source changes
    useEffect(() => {
        if (courseSource !== 'specific') {
            setAttributes({ selectedCourses: [] });
        }
    }, [courseSource]);

    const blockProps = useBlockProps({
        className: 'inr99-courses-grid-block',
        style: {
            '--inr99-primary-color': primaryColor,
            '--inr99-border-radius': `${borderRadius}px`,
        }
    });

    return (
        <div {...blockProps}>
            <InspectorControls>
                <PanelBody title={__('Layout Settings', 'inr99-lms-connector')} initialOpen={true}>
                    <SelectControl
                        label={__('Layout', 'inr99-lms-connector')}
                        value={layout}
                        options={[
                            { label: __('Grid', 'inr99-lms-connector'), value: 'grid' },
                            { label: __('List', 'inr99-lms-connector'), value: 'list' },
                        ]}
                        onChange={(value) => setAttributes({ layout: value })}
                    />
                    
                    {layout === 'grid' && (
                        <RangeControl
                            label={__('Columns', 'inr99-lms-connector')}
                            value={columns}
                            onChange={(value) => setAttributes({ columns: value })}
                            min={1}
                            max={4}
                        />
                    )}

                    <SelectControl
                        label={__('Card Style', 'inr99-lms-connector')}
                        value={cardStyle}
                        options={[
                            { label: __('Default', 'inr99-lms-connector'), value: 'default' },
                            { label: __('Minimal', 'inr99-lms-connector'), value: 'minimal' },
                            { label: __('Featured', 'inr99-lms-connector'), value: 'featured' },
                        ]}
                        onChange={(value) => setAttributes({ cardStyle: value })}
                    />
                </PanelBody>

                <PanelBody title={__('Course Selection', 'inr99-lms-connector')} initialOpen={false}>
                    <SelectControl
                        label={__('Course Source', 'inr99-lms-connector')}
                        value={courseSource}
                        options={[
                            { label: __('All Courses', 'inr99-lms-connector'), value: 'all' },
                            { label: __('Featured Courses', 'inr99-lms-connector'), value: 'featured' },
                            { label: __('Recent Courses', 'inr99-lms-connector'), value: 'recent' },
                            { label: __('By Category', 'inr99-lms-connector'), value: 'category' },
                            { label: __('Specific Courses', 'inr99-lms-connector'), value: 'specific' },
                        ]}
                        onChange={(value) => setAttributes({ courseSource: value })}
                    />

                    {courseSource === 'category' && (
                        <SelectControl
                            label={__('Select Category', 'inr99-lms-connector')}
                            value={selectedCategory}
                            options={[
                                { label: __('All Categories', 'inr99-lms-connector'), value: '' },
                                ...categories.map(cat => ({
                                    label: cat.name,
                                    value: cat.id
                                }))
                            ]}
                            onChange={(value) => setAttributes({ selectedCategory: value })}
                        />
                    )}

                    {courseSource === 'specific' && (
                        <div className="inr99-course-selector">
                            <label>{__('Select Courses', 'inr99-lms-connector')}</label>
                            {isLoading ? (
                                <p>{__('Loading courses...', 'inr99-lms-connector')}</p>
                            ) : (
                                <div className="inr99-course-list">
                                    {courses.map(course => (
                                        <label key={course.id} className="inr99-course-option">
                                            <input
                                                type="checkbox"
                                                checked={selectedCourses.includes(course.id)}
                                                onChange={(e) => {
                                                    const newCourses = e.target.checked
                                                        ? [...selectedCourses, course.id]
                                                        : selectedCourses.filter(id => id !== course.id);
                                                    setAttributes({ selectedCourses: newCourses });
                                                }}
                                            />
                                            <span>{course.title}</span>
                                        </label>
                                    ))}
                                </div>
                            )}
                        </div>
                    )}

                    <RangeControl
                        label={__('Number of Courses', 'inr99-lms-connector')}
                        value={limit}
                        onChange={(value) => setAttributes({ limit: value })}
                        min={1}
                        max={24}
                    />
                </PanelBody>

                <PanelBody title={__('Display Options', 'inr99-lms-connector')} initialOpen={false}>
                    <ToggleControl
                        label={__('Show Instructor', 'inr99-lms-connector')}
                        checked={showInstructor}
                        onChange={(value) => setAttributes({ showInstructor: value })}
                    />

                    <ToggleControl
                        label={__('Show Price', 'inr99-lms-connector')}
                        checked={showPrice}
                        onChange={(value) => setAttributes({ showPrice: value })}
                    />

                    <ToggleControl
                        label={__('Show Rating', 'inr99-lms-connector')}
                        checked={showRating}
                        onChange={(value) => setAttributes({ showRating: value })}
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

            <BlockControls>
                <ButtonGroup>
                    <Button
                        icon="grid-view"
                        isPressed={layout === 'grid'}
                        onClick={() => setAttributes({ layout: 'grid' })}
                        label={__('Grid View', 'inr99-lms-connector')}
                    />
                    <Button
                        icon="list-view"
                        isPressed={layout === 'list'}
                        onClick={() => setAttributes({ layout: 'list' })}
                        label={__('List View', 'inr99-lms-connector')}
                    />
                </ButtonGroup>
            </BlockControls>

            <div className={`inr99-courses-preview inr99-layout-${layout} inr99-columns-${columns}`}>
                {/* Preview placeholder or actual courses */}
                <ServerSideRender
                    block="inr99-lms/courses-grid"
                    attributes={{
                        layout,
                        courseSource,
                        selectedCourses,
                        selectedCategory,
                        limit,
                        columns,
                        showInstructor,
                        showPrice,
                        showRating,
                        cardStyle,
                        primaryColor,
                        borderRadius
                    }}
                />
            </div>
        </div>
    );
}

/**
 * Save function - returns InnerBlocks for dynamic rendering
 */
export function save({ attributes }) {
    const {
        layout,
        courseSource,
        selectedCourses,
        selectedCategory,
        limit,
        columns,
        showInstructor,
        showPrice,
        showRating,
        cardStyle,
        primaryColor,
        borderRadius
    } = attributes;

    const blockProps = useBlockProps.save({
        className: 'inr99-courses-grid-block',
        style: {
            '--inr99-primary-color': primaryColor,
            '--inr99-border-radius': `${borderRadius}px`,
            '--inr99-columns': columns,
        },
        'data-layout': layout,
        'data-source': courseSource,
        'data-courses': JSON.stringify(selectedCourses),
        'data-category': selectedCategory,
        'data-limit': limit,
        'data-show-instructor': showInstructor,
        'data-show-price': showPrice,
        'data-show-rating': showRating,
        'data-card-style': cardStyle,
    });

    return (
        <div {...blockProps}>
            <InnerBlocks.Content />
        </div>
    );
}

// Register the block
registerBlockType('inr99-lms/courses-grid', {
    edit: Edit,
    save,
    icon: coursesIcon,
    example: {
        attributes: {
            layout: 'grid',
            courseSource: 'all',
            limit: 3,
            columns: 3,
            showInstructor: true,
            showPrice: true,
            showRating: true,
        },
    },
});

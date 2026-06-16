/**
 * Example dynamic block.
 *
 * Demonstrates the editor-side patterns you'll reuse across LearnDash blocks:
 *  - a course picker populated from the plugin's REST route via apiFetch;
 *  - editable text via RichText stored in block attributes;
 *  - server-side output (see render.php) — the save() function returns null.
 */
import './editor.css';
import { registerBlockType } from '@wordpress/blocks';
import { useBlockProps, InspectorControls, RichText } from '@wordpress/block-editor';
import { PanelBody, ComboboxControl } from '@wordpress/components';
import { useState, useEffect } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';

registerBlockType( 'ldpt/example', {
	edit( { attributes, setAttributes } ) {
		const blockProps = useBlockProps( { className: 'ldpt-example ldpt-example--editor' } );
		const { courseId, heading, message } = attributes;

		const [ courses, setCourses ] = useState( [] );

		useEffect( () => {
			apiFetch( { path: '/ldpt/v1/courses' } )
				.then( ( data ) =>
					setCourses( data.map( ( p ) => ( { value: p.id, label: p.title } ) ) )
				)
				.catch( () => {} );
		}, [] );

		return (
			<>
				<InspectorControls>
					<PanelBody title={ __( 'Settings', 'ld-plugin-template' ) }>
						<ComboboxControl
							label={ __( 'Course', 'ld-plugin-template' ) }
							value={ courseId || null }
							options={ courses }
							onChange={ ( val ) => setAttributes( { courseId: val ? parseInt( val, 10 ) : 0 } ) }
							help={ __( 'Pick the course this block links to.', 'ld-plugin-template' ) }
						/>
					</PanelBody>
				</InspectorControls>
				<div { ...blockProps }>
					<RichText
						tagName="h3"
						className="ldpt-example__heading"
						placeholder={ __( 'Add a heading…', 'ld-plugin-template' ) }
						value={ heading }
						onChange={ ( val ) => setAttributes( { heading: val } ) }
						allowedFormats={ [ 'core/bold', 'core/italic' ] }
					/>
					<RichText
						tagName="p"
						className="ldpt-example__message"
						placeholder={ __( 'Add a message…', 'ld-plugin-template' ) }
						value={ message }
						onChange={ ( val ) => setAttributes( { message: val } ) }
						allowedFormats={ [ 'core/bold', 'core/italic' ] }
					/>
				</div>
			</>
		);
	},

	// Dynamic block: markup is produced by render.php.
	save() {
		return null;
	},
} );

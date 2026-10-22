<?php
/**
 * Default check repository.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checker;

use Theme_Check2\Checks\General\Index_File_Check;
use Theme_Check2\Checks\General\Functions_Php_Check;
use Theme_Check2\Checks\General\Screenshot_Check;
use Theme_Check2\Checks\General\Style_Css_Header_Check;
use Theme_Check2\Checks\General\Style_Css_Metadata_Check;
use Theme_Check2\Checks\General\Style_Tags_Check;
use Theme_Check2\Checks\General\Text_Domain_Consistency_Check;
use Theme_Check2\Checks\General\Theme_Json_Schema_Check;
use Theme_Check2\Checks\General\Theme_Json_Validity_Check;
use Theme_Check2\Checks\Accessibility\Screen_Reader_Text_Check;
use Theme_Check2\Checks\Performance\Enqueued_Resources_Check;
use Theme_Check2\Checks\Performance\Duplicate_Assets_Check;
use Theme_Check2\Checks\Performance\Enqueue_Scope_Check;
use Theme_Check2\Checks\Performance\Large_Image_Files_Check;
use Theme_Check2\Checks\Performance\Remote_Assets_Check;
use Theme_Check2\Checks\Performance\Static_Cdn_Check;
use Theme_Check2\Checks\Performance\Theme_Asset_Size_Check;
use Theme_Check2\Checks\Performance\Theme_Scripts_In_Footer_Check;
use Theme_Check2\Checks\General\Deprecated_Functions_Check;
use Theme_Check2\Checks\Security\Dangerous_Functions_Check;
use Theme_Check2\Checks\Security\Database_Prepare_Check;
use Theme_Check2\Checks\Security\Input_Sanitization_Check;
use Theme_Check2\Checks\Security\Output_Escaping_Check;
use Theme_Check2\Checks\Theme_Repo\Required_Headers_Check;
use Theme_Check2\Checks\Theme_Repo\Screenshot_Requirements_Check;
use Theme_Check2\Checks\Theme_Repo\Theme_Uri_Check;
use Theme_Check2\Checks\Theme_Repo\Version_Format_Check;

class Default_Check_Repository implements Check_Repository_Interface {
	/**
	 * Returns the default checks collection.
	 *
	 * @return Check_Collection
	 */
	public function get_checks(): Check_Collection {
		$checks = apply_filters(
			'theme_check2_checks',
			array(
				new Style_Css_Header_Check(),
				new Style_Css_Metadata_Check(),
				new Style_Tags_Check(),
				new Index_File_Check(),
				new Functions_Php_Check(),
				new Screenshot_Check(),
				new Theme_Json_Validity_Check(),
				new Theme_Json_Schema_Check(),
				new Text_Domain_Consistency_Check(),
				new Deprecated_Functions_Check(),
				new Required_Headers_Check(),
				new Theme_Uri_Check(),
				new Screenshot_Requirements_Check(),
				new Version_Format_Check(),
				new Screen_Reader_Text_Check(),
				new Enqueued_Resources_Check(),
				new Duplicate_Assets_Check(),
				new Enqueue_Scope_Check(),
				new Static_Cdn_Check(),
				new Large_Image_Files_Check(),
				new Remote_Assets_Check(),
				new Theme_Asset_Size_Check(),
				new Theme_Scripts_In_Footer_Check(),
				new Output_Escaping_Check(),
				new Input_Sanitization_Check(),
				new Dangerous_Functions_Check(),
				new Database_Prepare_Check(),
			)
		);

		return new Check_Collection( is_array( $checks ) ? $checks : array() );
	}
}

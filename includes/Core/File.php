<?php namespace geminorum\gNetwork\Core;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

class File extends Base
{

	/**
	 * Checks whether a file or directory exists.
	 * NOTE: wraps `file_exists()` and uses current install absolute path.
	 * @SEE: `clearstatcache()`
	 *
	 * @param mixed $path
	 * @param string $base
	 * @return bool
	 */
	public static function exists( mixed $path, ?string $base = NULL ): bool
	{
		if ( ! $path = Text::force( $path ) )
			return FALSE;

		$base = is_null( $base ) ? ABSPATH : self::trail( $base ?: '' );

		return @file_exists( sprintf( '%s%s', $base, $path ) );
	}

	/**
	 * Tells whether a file exists and is readable.
	 *
	 * @param mixed $path
	 * @return bool
	 */
	public static function readable( mixed $path ): bool
	{
		if ( ! $path = Text::force( $path ) )
			return FALSE;

		return @is_readable( $path );
	}

	/**
	 * Tells whether the filename is writable.
	 * NOTE: wraps the `wp_is_writable()` with fallback to `is_writable()`
	 *
	 * @param mixed $path
	 * @return bool
	 */
	public static function writable( mixed $path ): bool
	{
		if ( ! $path = Text::force( $path ) )
			return FALSE;

		if ( function_exists( 'wp_is_writable' ) )
			return wp_is_writable( $path );

		return @is_writable( $path );
	}

	/**
	 * Retrieves the filetype from the filename.
	 * NOTE: wrapper for `wp_check_filetype()` with check for *all* mime-types.
	 *
	 * @param string $filename
	 * @param array $mimes
	 * @return array
	 */
	public static function type( string $filename, ?array $mimes = NULL ): array
	{
		return wp_check_filetype( $filename, $mimes ?? wp_get_mime_types() );
	}

	/**
	 * Appends a trailing slash.
	 * @source `trailingslashit()`
	 *
	 * Will remove trailing forward and backslashes if it exists already before
	 * adding a trailing forward slash. This prevents double slashing a string or path.
	 *
	 * @param string $path
	 * @return string
	 */
	public static function trail( string $path ): string
	{
		return $path ? ( self::untrail( $path ).\DIRECTORY_SEPARATOR ) : $path;
	}

	/**
	 * Removes trailing forward slashes and backslashes if they exist.
	 * @source `untrailingslashit()`
	 *
	 * @param string $path
	 * @return string
	 */
	public static function untrail( string $path ): string
	{
		return $path ? rtrim( $path, '/\\' ) : $path;
	}

	/**
	 * Normalizes a filesystem path.
	 *
	 * On windows systems, replaces backslashes with forward slashes
	 * and forces upper-case drive letters.
	 *
	 * Allows for two leading slashes for Windows network shares, but
	 * ensures that all other duplicate slashes are reduced to a single.
	 *
	 * NOTE: has no `wp_is_stream()` checks
	 *
	 * @source: `wp_normalize_path()`
	 *
	 * @param mixed $path
	 * @return string
	 */
	public static function normalize( mixed $path ): string
	{
		if ( ! $path = Text::force( $path ) )
			return '';

		$path = str_replace( '\\', '/', $path );

		// Replace multiple slashes down to a singular, allowing for network shares having two slashes.
		$path = (string) preg_replace( '|(?<=.)/+|', '/', $path );

		// Windows paths should uppercase the drive letter.
		if ( ':' === substr( $path, 1, 1 ) )
			$path = ucfirst( $path );

		return $path;
	}

	/**
	 * Returns canonicalized absolute pathname.
	 *
	 * It replaces (consecutive) occurrences of `/` and `\\` with
	 * whatever is in DIRECTORY_SEPARATOR, and processes `/.` and `/..` fine.
	 * Paths returned contain no (back)slash at position `0` (beginning of the string) or
	 * position `-1` (ending).
	 *
	 * NOTE: Alternative to `realpath()` with support of `.`/`..`
	 * NOTE: `realpath()` does not work on files that do not exist.
	 *
	 * @source https://www.php.net/manual/en/function.realpath.php#84012
	 *
	 * @param mixed $path
	 * @param null|string $separator
	 * @return string
	 */
	public static function absolutePath( mixed $path, ?string $separator = NULL ): string
	{
		if ( ! $path = Text::force( $path ) )
			return '';

		$separator ??= DIRECTORY_SEPARATOR;

		$path      = preg_replace( '/[\/\]+/', '/', $path );
		$path      = str_replace( [ '/', '\\' ], $separator, $path );
		$parts     = array_filter( explode( $separator, $path ), 'strlen' );
		$absolutes = [];

		foreach ( $parts as $part ) {

			if ( '.' === $part )
				continue;

			if ( '..' === $part )
				array_pop( $absolutes );

			else
				$absolutes[] = $part;
		}

		return implode( $separator, $absolutes );
	}

	/**
	 * Returns trailing name component of path.
	 * If the filename ends in suffix this will also be cut off.
	 * NOTE: I18N friendly version of `basename()`
	 * @source `wp_basename()`
	 *
	 * @param mixed $path
	 * @param string $suffix
	 * @return string
	 */
	public static function basename( mixed $path, string $suffix = '' ): string
	{
		if ( ! $path = Text::force( $path ) )
			return '';

		return urldecode( basename( str_replace( [ '%2F', '%5C' ], '/', urlencode( $path ) ), $suffix ) );
	}

	/**
	 * Retrieves filename from given path or URL.
	 *
	 * @param mixed $path
	 * @param array $mimes
	 * @return string
	 */
	public static function filename( mixed $path, ?array $mimes = NULL ): string
	{
		if ( ! $path = Text::force( $path ) )
			return '';

		$type = self::type( self::basename( $path ), $mimes ?? wp_get_mime_types() );
		return self::basename( $path, empty( $type['ext'] ) ? '' : ('.'. $type['ext'] ) );
	}

	/**
	 * Returns only the last extension for given filepath.
	 *
	 * @param string $filepath
	 * @return false|string
	 */
	public static function fileExt( mixed $filepath ): false|string|null
	{
		if ( ! $filepath = Text::force( $filepath ) )
			return FALSE;

		preg_match( '/\.[^\.]+$/i', trim( $filepath ), $extension );

		return $extension[0] ?? NULL;
	}

	/**
	 * Returns a filename of a temporary unique file.
	 * NOTE: does not delete the file/can not use extensions.
	 * @source `wp_tempnam()` without length checks
	 *
	 * Please note that the calling function must delete or move the file.
	 * The filename is based off the passed parameter or defaults to the current
	 * Unix-timestamp, while the directory can either be passed as well,
	 * or by leaving it blank, default to a writable temporary directory.
	 *
	 * @param string $name
	 * @param string $directory
	 * @return string
	 */
	public static function tempName( string $name = '', string $directory = '' ): string
	{
		$directory = $directory ?: get_temp_dir();

		if ( empty( $name ) || in_array( $name, [ '.', '/', '\\' ], TRUE ) )
			$name = uniqid();

		// Use the base-name of the given file without the extension
		// as the name for the temporary directory
		$temp = preg_replace( '|\.[^.]*$|', '', basename( $name ) );

		// If the folder is false, use its parent directory name instead.
		if ( ! $temp )
			return self::tempName( dirname( $name ), $directory );

		// Suffix some random data to avoid filename conflicts.
		$temp.= '-'.wp_generate_password( 6, FALSE );
		$temp.= '.tmp';
		$temp = $directory.wp_unique_filename( $directory, $temp );

		$fp = @fopen( $temp, 'x' );

		if ( ! $fp && self::writable( $directory ) && file_exists( $temp ) )
			return self::tempName( $name, $directory );

		if ( $fp )
			fclose( $fp );

		return $temp;
	}

	/**
	 * Create temporary file in system temporary directory.
	 * @source https://developer.wordpress.org/reference/functions/wp_tempnam/#comment-3082
	 *
	 * @param string $name
	 * @param string $content
	 * @return string
	 */
	public static function sysTempName( string $name, string $content ): string
	{
		$sep  = DIRECTORY_SEPARATOR;
		$file = $sep.trim( sys_get_temp_dir(), $sep ).$sep.ltrim( $name, $sep );

		@file_put_contents( $file, $content );

		register_shutdown_function(
			static function () use ( $file ) {
				self::unlink( $file );
			} );

		return $file;
	}

	/**
	 * Joins two filesystem paths together.
	 * @source `path_join()`
	 *
	 * @param string $base
	 * @param string $path
	 * @return string
	 */
	public static function join( string $base, string $path ): string
	{
		return self::isAbsolute( $path )
			? $path
			: rtrim( $base, '/' ).'/'.ltrim( $path, '/' );
	}

	/**
	 * Tests if a given filesystem path is absolute.
	 * For example, '/foo/bar', or 'c:\windows'.
	 * @source `path_is_absolute()`
	 *
	 * @param string $path
	 * @return bool
	 */
	public static function isAbsolute( string $path ): bool
	{
		// Check to see if the path is a stream and check to see if it's an actual
		// path or file as `realpath()` does not support stream wrappers.
		if ( wp_is_stream( $path ) && ( is_dir( $path ) || is_file( $path ) ) )
			return TRUE;

		// This is definitive if true but fails if $path does not exist or contains
		// a symbolic link.
		if ( realpath( $path ) === $path )
			return TRUE;

		if ( strlen( $path ) === 0 || '.' === $path[0] )
			return FALSE;

		// Windows allows absolute paths like this.
		if ( preg_match( '#^[a-zA-Z]:\\\\#', $path ) )
			return TRUE;

		// Normalized Windows paths for local filesystem and network shares (forward slashes).
		if ( preg_match( '#(^[a-zA-Z]+:/|^//[\w!@\#\$%\^\(\)\-\'{}\.~]{1,15})#', $path ) )
			return TRUE;

		// A path starting with / or \ is absolute; anything else is relative.
		return ( '/' === $path[0] || '\\' === $path[0] );
	}

	// http://stackoverflow.com/a/4994188
	// core has `sanitize_file_name()` but with certain mime types
	public static function escFilename( mixed $path ): string
	{
		if ( ! $path = Text::force( $path ) )
			return '';

		// Everything to lower and no spaces begin or end
		$path = strtolower( trim( $path ) );

		// Adding `-` for spaces and union characters.
		$path = str_replace( [ ' ', '&', '\r\n', '\n', '+', ',' ], '-', $path );

		// Delete and replace rest of special chars
		$path = preg_replace( [ '/[^a-z0-9\-<>]/', '/[\-]+/', '/<[^>]*>/' ], [ '', '-', '' ], $path );

		return $path;
	}

	// ORIGINALLY BASED ON: `Secure Folder wp-content/uploads` 1.2
	// BY: `Daniel Satria` <http://ruanglaba.com>
	// puts `index.html` on given folder and subs
	public static function putIndexHTML( string $base, string $index ): void
	{
		copy( $index, $base.'/index.html' );

		if ( $dir = opendir( $base ) )
			while ( FALSE !== ( $file = readdir( $dir ) ) )
				if ( is_dir( $base.'/'.$file ) && ! in_array( $file, [ '.', '..' ], TRUE ) )
					self::putIndexHTML( $base.'/'. $file, $index );

		closedir( $dir );
	}

	/**
	 * Puts `.donotbackup` on a given folder.
	 *
	 * @param string $path
	 * @param bool $check_folder
	 * @param bool $force_overwrite
	 * @return bool
	 */
	public static function putDoNotBackup( string $path, bool $check_folder = TRUE, bool $force_overwrite = FALSE ): bool
	{
		if ( ! $force_overwrite && self::exists( '.donotbackup', $path ) )
			return TRUE;

		return self::putContents(
			'.donotbackup',
			'This directory (and its sub-directories) will be excluded from the backup.',
			$path,
			FALSE,
			$check_folder
		);
	}

	/**
	 * Puts `.htaccess` deny from all on a given folder.
	 *
	 * @param string $path
	 * @param bool $check_folder
	 * @param bool $force_overwrite
	 * @return bool
	 */
	public static function putHTAccessDeny( string $path, bool $check_folder = TRUE, bool $force_overwrite = FALSE ): bool
	{
		if ( ! $force_overwrite && self::exists( '.htaccess', $path ) )
			return TRUE;

		return self::putContents(
			'.htaccess',
			self::htaccessProtect(),
			$path,
			FALSE,
			$check_folder
		);
	}

	/**
	 * Reads entire file into a string.
	 * NOTE: wrapper for `file_get_contents()`
	 *
	 * TODO: use `$wp_filesystem`
	 * @REF: https://github.com/markjaquith/feedback/issues/33
	 * @REF: `$wp_filesystem->get_contents()`
	 *
	 * @param mixed $filename
	 * @return string
	 */
	public static function getContents( mixed $filename ): string
	{
		if ( ! $filename = Text::force( $filename ) )
			return '';

		return @file_get_contents( $filename );
	}

	// NOTE: wrapper for `file_put_contents()`
	public static function putContents(
		string $filename,
		string $contents,
		?string $path = NULL,
		bool $append = TRUE,
		bool $check_folder = FALSE,
	): false|int {

		$dir = FALSE;

		if ( is_null( $path ) ) {

			$dir = WP_CONTENT_DIR;

		} else if ( $check_folder ) {

			$dir = wp_mkdir_p( $path );

			if ( TRUE === $dir )
				$dir = $path;

		} else if ( self::writable( $path ) ) {

			$dir = $path;
		}

		if ( ! $dir )
			return $dir;

		return file_put_contents(
			self::join( $dir, $filename ),
			$contents.PHP_EOL,
			$append ? FILE_APPEND : 0
		);
	}

	/**
	 * Reads the last n lines of a file without reading through all of it.
	 * @source http://stackoverflow.com/a/6451391
	 *
	 * @param string $path
	 * @param int $count
	 * @param int $block_size
	 * @return array
	 */
	public static function getLastLines( $path, $count, $block_size = 512 )
	{
		// We will always have a fragment of a non-complete line
		// keep this in here till we have our next entire line.
		$leftover = '';

		$lines  = [];
		$handle = fopen( $path, 'r' );

		// Go to the end of the file
		fseek( $handle, 0, SEEK_END );

		do {

			// Need to know whether we can actually go back
			$can_read = $block_size; // $block_size in bytes

			if ( ftell( $handle ) < $block_size )
				$can_read = ftell( $handle );

			if ( ! $can_read )
				break;

			// Go back as many bytes as we can
			// read them to $data and then move the file pointer
			// back to where we were.
			fseek( $handle, -$can_read, SEEK_CUR );
			$data = fread( $handle, $can_read );
			$data.= $leftover;
			fseek( $handle, -$can_read, SEEK_CUR );

			// Splits lines by `\n`. Then reverse them,
			// now the last line is most likely not a complete
			// line which is why we do not directly add it, but
			// append it to the data read the next time.
			$split_data = array_reverse( explode( "\n", $data ) );
			$new_lines  = array_slice( $split_data, 0, -1 );
			$lines      = array_merge( $lines, $new_lines );
			$leftover   = $split_data[count( $split_data ) - 1];

		} while ( count( $lines ) < $count && 0 != ftell( $handle ) );

		if ( 0 === ftell( $handle ) )
			$lines[] = $leftover;

		fclose( $handle );

		// Usually, we will read too many lines, correct that here.
		return array_slice( $lines, 0, $count );
	}

	// @REF: https://gist.github.com/eusonlito/5099936
	public static function getFolderSize( string $path, bool $format = TRUE ): int|string
	{
		$size = 0;

		foreach ( glob( rtrim( $path, '/' ).'/*', GLOB_NOSORT ) as $each )
			$size += is_file( $each ) ? filesize( $each ) : self::getFolderSize( $each, FALSE );

		return $format ? self::formatSize( $size ) : $size;
	}

	/**
	 * Determines the file size without any acrobatics.
	 * @source http://stackoverflow.com/a/6674672
	 *
	 * @param string $path
	 * @param bool $format
	 * @return int|string
	 */
	public static function getSize( string $path, bool $format = TRUE ): int|string
	{
		$size = 0;

		if ( $path && ( $fh = fopen( $path, 'r+' ) ) ) {
			$stat = fstat( $fh );
			fclose( $fh );
			$size = Number::notNegative( $stat['size'] );
		}

		return $format ? self::formatSize( $size ) : $size;
	}

	/**
	 * Wrapper for PHP `filesize()` with filters and casting the result as an integer.
	 * @source `wp_filesize()` @since WP 6.0
	 *
	 * @param string $path
	 * @return int
	 */
	public static function size( string $path ): int
	{
		if ( function_exists( 'wp_filesize' ) )
			return (int) wp_filesize( $path );

		if ( ! $path || ! file_exists( $path ) )
			return 0;

		return Number::notNegative( @filesize( $path ) );
	}

	/**
	 * Converts a number of bytes to the largest unit the bytes will fit into.
	 *
	 * It is easier to read `1 KB` than `1024 bytes` and `1 MB` than
	 * `1048576 bytes`. Converts number of bytes to human readable number by
	 * taking the number of that unit that the bytes will go into it.
	 *
	 * Please note that integers in PHP are limited to 32 bits, unless they are
	 * on 64 bit architecture, then they have 64 bit size. If you need to place
	 * the larger size then what PHP integer type will hold, then use a string.
	 * It will be converted to a double, which should always have 64 bit length.
	 *
	 * Technically the correct unit names for powers of 1024 are `KiB`, `MiB` etc.
	 *
	 * NOTE: WordPress core function without `number_format_i18n()`
	 * @source `size_format()`
	 *
	 * @param int $bytes
	 * @param int $decimals
	 * @return string
	 */
	public static function formatSize( $bytes, $decimals = 0 )
	{
		if ( 0 === $bytes )
			return number_format( 0, $decimals ).' B';

		$quant = [
			'YB' => 1024 * 1024 * 1024 * 1024 * 1024 * 1024 * 1024 * 1024,
			'ZB' => 1024 * 1024 * 1024 * 1024 * 1024 * 1024 * 1024,
			'EB' => 1024 * 1024 * 1024 * 1024 * 1024 * 1024,
			'PB' => 1024 * 1024 * 1024 * 1024 * 1024,
			'TB' => 1024 * 1024 * 1024 * 1024,
			'GB' => 1024 * 1024 * 1024,
			'MB' => 1024 * 1024,
			'KB' => 1024,
			'B'  => 1,
		];

		foreach ( $quant as $unit => $mag )
			if ( (float) $bytes >= $mag )
				return number_format( $bytes / $mag, $decimals ).' '.$unit;

		return FALSE;
	}

	// @REF: https://www.php.net/manual/en/function.disk-free-space.php#103382
	// @SEE: https://en.wikipedia.org/wiki/Binary_prefix
	// @SEE: https://en.wikipedia.org/wiki/International_System_of_Units#Prefixes
	// @USAGE: `File::prefixSI( disk_free_space( '.' ) )`
	public static function prefixSI( $bytes, $poweroftwo = TRUE )
	{
		if ( $poweroftwo ) {

			$base   = 1024;
			$prefix = [ 'B', 'KiB', 'MiB', 'GiB', 'TiB', 'PiB', 'EiB', 'ZiB', 'YiB' ];

		} else {

			$base   = 1000;
			$prefix = [ 'B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB' ];
		}

		$class = min( (int) log( $bytes, $base ), count( $prefix ) - 1 );

		return sprintf( '%1.2f', $bytes / pow( $base, $class ) ).' '.$prefix[$class];
	}

	public static function unlink( string $file_path ): bool
	{
		// phpcs:ignore: WordPress.WP.AlternativeFunctions.unlink_unlink
		return @unlink( self::normalize( $file_path ) );
	}

	public static function remove( string|array $files ): int
	{
		$count = 0;

		foreach ( (array) $files as $file )
			if ( self::unlink( self::normalize( $file ) ) )
				++$count;

		return $count;
	}

	/**
	 * Removes a directory and it's contents.
	 * @source https://www.php.net/manual/en/function.rmdir.php#117354
	 *
	 * @param string $target
	 * @return bool
	 */
	public static function removeDir( $target )
	{
		if ( empty( $target ) )
			return FALSE;

		if ( ! $directory = @opendir( $target ) )
			return FALSE;

		while ( FALSE !== ( $item = readdir( $directory ) ) ) {

			if ( in_array( $item, [ '.', '..' ] ) )
				continue;

			$path = self::join( $target, $item );

			if ( is_dir( $path ) )
				self::removeDir( $path );

			else
				self::unlink( $path );
		}

		closedir( $directory );

		return rmdir( $target );
	}

	/**
	 * Deletes all files in a directory matching a pattern.
	 * @source https://www.php.net/manual/en/function.unlink.php#109971
	 *
	 * @param string $path
	 * @param string $pattern
	 * @return bool
	 */
	public static function emptyDirPattern( $path, $pattern )
	{
		if ( empty( $path ) )
			return FALSE;

		array_map(
			'unlink',
			glob( sprintf( '%s%s%s', $path, \DIRECTORY_SEPARATOR, $pattern ) )
		);

		return TRUE;
	}

	public static function emptyDir( $path, $put_access_deny = FALSE )
	{
		if ( ! $path )
			return FALSE;

		try {

			// @SOURCE: http://stackoverflow.com/a/4594268
			foreach ( new \DirectoryIterator( $path ) as $file )
				if ( ! $file->isDot() )
					self::unlink( $file->getPathname() );

		} catch ( \Exception $e ) {

			self::_log( $e->getMessage().': '.sprintf( '%s', $path ) );
		}

		return $put_access_deny ? self::putHTAccessDeny( $path, FALSE ) : TRUE;
	}

	/**
	 * Lists files and directories inside the specified path.
	 *
	 * @param string $path
	 * @param bool $full
	 * @return array
	 */
	public static function listDir( $path, $full = TRUE )
	{
		if ( self::empty( $path ) )
			return [];

		$list = [];
		$path = self::normalize( $path );
		$base = $full ? $path : self::basename( $path );

		if ( ! $directory = @scandir( $path ) )
			return $list;

		foreach ( $directory as $item ) {

			if ( in_array( $item, [ '..', '.' ] ) )
				continue;

			$file = self::normalize( rtrim( $path, '/' ).'/'.$item );

			if ( is_dir( $file ) )
				$list[$base][] = self::listDir( $file, $full );

			else if ( $full )
				$list[$base][] = $file;

			else
				$list[$base][] = $item;
		}

		return $list;
	}

	/**
	 * Returns the entire number of files including all child directories.
	 * @source https://www.jonasjohn.de/snippets/php/count-files-recursive.htm
	 *
	 * @param string $path
	 * @return int
	 */
	public static function countDIR( $path )
	{
		$path = self::trail( $path ); // Ensure that the path contains an ending slash.

		$count  = 0;
		$handle = opendir( $path );

		if ( ! $handle )
			return -1;

		while ( $file = readdir( $handle ) ) {

			if ( $file === '.' || $file === '..' )
				continue;

			if ( is_dir( $path.$file ) )
				$count += self::countDIR( $path.$file );

			else
				$count++; // increase file count
		}

		closedir( $handle );

		return $count;
	}

	// Outputs up to `5MB` is kept in memory, if it becomes bigger
	// it will automatically be written to a temporary file.
	// @REF: http://php.net/manual/en/function.fputcsv.php#74118
	public static function toCSV( array $data, ?int $maxmemory = NULL ): string
	{
		if ( is_null( $maxmemory ) )
			$maxmemory = 5 * 1024 * 1024; // `5MB`

		$handle = fopen( 'php://temp/maxmemory:'.$maxmemory, 'r+' );

		foreach ( $data as $fields ) {

			// @SEE: https://github.com/parsecsv/parsecsv-for-php/issues/167
			fputcsv( $handle, $fields, ',', '"', '\\' );
		}

		rewind( $handle );

		$csv = stream_get_contents( $handle );

		fclose( $handle );

		return $csv;
	}

	// The most-perfect or least imperfect CSV file parsing, taking in account line-endings in cells.
	// @source https://gist.github.com/rmpel/ce4892bb180b7bae6ce73717f2f76fc2
	public static function fromCSV(
		string $file,
		string $separator = ',',
		string $encapsulation = '"',
		?string $replace_encapsed_le_with = NULL,
	): array {

		$virtual_lines = [];
		$encapsulated  = FALSE;
		$virtual_line  = '';

		foreach ( file( $file ) as $line ) {

			$chars = str_split( trim( $line ) );
			$chars[] = "\n"; // certain line ending

			foreach ( $chars as $i => $char ) {

				if ( $char === $encapsulation ) {

					if ( $chars[$i-1] === "\\" && ( $chars[$i-2] !== "\\" || $chars[$i-3] === "\\" ) && $chars[$i+1] !== $encapsulation ) {

						// Not an escaped quote, here for clarification!

					} else {

						$encapsulated = ! $encapsulated;
					}
				}

				if ( "\n" === $char ) {

					if ( ! $encapsulated ) {

						$virtual_lines[] = $virtual_line;
						$virtual_line = '';

						continue;

					} else {

						$char = $replace_encapsed_le_with ?? "\n";
					}
				}

				$virtual_line.= $char;
			}
		}

		$virtual_lines = array_map( 'str_getcsv', $virtual_lines );

		while ( ( $end = end( $virtual_lines ) ) && ! array_filter( $end ) )
			array_pop( $virtual_lines );

		return $virtual_lines;
	}

	// @REF: https://www.hashbangcode.com/article/remove-last-line-file-php
	public static function processCSVbyLine( string $file, ?callable $callback, array $args = [] ): bool|array
	{
		if ( ! is_callable( $callback ) )
			return FALSE;

		// Reads the file into an array.
		$rows = file( $file );

		if ( empty( $rows ) || count( $rows ) < 2 )
			return FALSE;

		$row = trim( array_pop( $rows ) );

		if ( empty( $row ) )
			return FALSE;

		$raw  = str_getcsv( $row );
		$data = array_combine( str_getcsv( $rows[0] ), $raw );

		try {

			if ( ! $results = call_user_func_array( $callback, [ $data, $raw, $row, $args ] ) )
				return $results;

		} catch ( \Exception $e ) {

			return [ $data, $raw, $row, $e->getMessage() ]; // avoid trimming the source
		}

		$handle = fopen( $file, 'w' );

		fputs( $handle, join( '', $rows ) );
		fclose( $handle );

		unset( $file, $rows );

		return TRUE;
	}

	// NOTE: WTF: this method has no use for any kind of data!
	// @REF: https://www.hashbangcode.com/article/remove-last-line-file-php
	public static function processCSVbyLine_STUPID( $file, $callback )
	{
		$handle = fopen( $file, 'r' );
		$size   = filesize( $file );
		$break  = FALSE;
		$start  = FALSE;
		$bite   = 50; // the number of bytes to look at

		// Puts pointer to the end of the file
		fseek( $handle, 0, SEEK_END );

		while ( FALSE === $break && FALSE === $start ) {

			$pos = ftell( $handle ); // get the current file position

			if ( $pos < $bite ) {

				// if the position is less than a bite then go to the start of the file
				rewind( $handle );

			} else {

				// move back $bite characters into the file
				fseek( $handle, -$bite, SEEK_CUR );
			}

			// read $bite characters of the file into a string
			$string = fread( $handle, $bite )
				or die ( "Can't read from file ".$file."." ); // FIXME

			// if we happen to have read to the end of the file then we need to ignore
			// the last line as this will be a newline character
			if ( $pos + $bite >= $size)
				$string = substr_replace( $string, '', -1 );

			// since we `fread()` forward into the file we need to back up $bite characters
			if ( $pos < $bite )
				// if the position is less than a bite then go to the start of the file
				rewind( $handle );
			else
				// move back $bite characters into the file
				fseek( $handle, -$bite, SEEK_CUR );

			// is there a line break in the string we read?
			if ( is_int( $lb = strrpos( $string, "\n" ) ) ) {
				// set $break to true so that we break out of the loop
				$break = TRUE;
				// the last line in the file is right after the line break
				$line_end = ftell( $handle ) + $lb + 1;

				self::_log( $line_end );
			}

			self::_log( $string );

			// break out of the loop if we are at the beginning of the file
			if ( 0 == ftell( $handle ) )
				$start = TRUE;
		}

		if ( TRUE === $break ) {

			// if we have found a line break then read the file into a string
			// to writing without the last line
			rewind( $handle );
			$file_minus_lastline = fread( $handle, $line_end );

			fclose( $handle );

			// open the file in write mode and truncate it
			$handle = fopen( $file, 'w+' );
			fputs( $handle, $file_minus_lastline );
			fclose( $handle );

		} else {

			// close the file, nothing else to do.
			fclose( $handle );
		}
	}

	// @REF: https://paulund.co.uk/html5-download-attribute
	public static function download( string $path, ?string $name = NULL, string $mime = 'application/octet-stream' ): bool
	{
		if ( ! self::readable( $path ) )
			return FALSE;

		if ( ! is_file( $path ) )
			return FALSE;

		// @ini_set( 'zlib.output_compression', 'Off' );
		// @ini_set( 'zlib.output_handler', '' );
		// @ini_set( 'output_buffering', 'Off' );
		// @ini_set( 'output_handler', '' );

		header( 'Content-Description: File Transfer' );
		header( 'Pragma: public' ); // required
		header( 'Expires: 0' ); // no cache
		header( 'Cache-Control: must-revalidate, post-check=0, pre-check=0' );
		header( 'Cache-Control: private', FALSE );
		header( 'Content-Type: '.$mime );
		header( 'Content-Length: '.self::size( $path ) );
		header( 'Content-Disposition: attachment; filename="'.( $name ?? basename( $path ) ).'"' );
		header( 'Content-Transfer-Encoding: binary' );
		header( 'Connection: close' );

		// @ob_clean();
		// @flush();

		readfile( $path );

		exit;
	}

	/**
	 * Includes and evaluates the specified file.
	 *
	 * @see https://konstantin.blog/2021/php-benchmark-include-vs-file_get_contents/
	 * @see `get_file_data()`
	 *
	 * @param string $filepath
	 * @param mixed $fallback
	 * @return mixed
	 */
	public static function requireData( string $filepath, mixed $fallback = FALSE ): mixed
	{
		$path = self::normalize( $filepath );
		return self::readable( $path )
			? require( $path )
			: $fallback;
	}

	/**
	 * Stores an array in a file to access as an array later.
	 * @source https://stackoverflow.com/a/55421531
	 *
	 * @param string $filename
	 * @param mixed $data
	 * @param string $path
	 * @return false|int
	 */
	public static function storeData( string $filename, mixed $data, ?string $path = NULL ): false|int
	{
		return self::putContents(
			$filename,
			sprintf( '<?php return %s;', var_export( $data, TRUE ) ),
			$path
		);
	}

	/**
	 * Prepares a filename with the site name and current date.
	 *
	 * @param string $suffix
	 * @param string $prefix
	 * @param false|string $date_format
	 * @return string
	 */
	public static function prepName( $suffix = NULL, $prefix = NULL, $date_format = NULL )
	{
		$filename = '';

		if ( $prefix )
			$filename.= $prefix.'-';

		$filename.= URL::prepTitle( get_option( 'home' ), TRUE );

		if ( FALSE !== $date_format )
			$filename.= '-'.wp_date( $date_format ?? 'Ymd' );

		if ( $suffix )
			$filename.= '-'.$suffix;

		return $filename;
	}

	// @REF: https://www.tutorialsmade.com/find-string-get-line-number-file-using-php/
	public static function find_line_number_by_string( $filename, $search, $case_sensitive = FALSE )
	{
		$line_number = '';

		if ( $file_handler = fopen( $filename, "r" ) ) {

			$i = 0;

			while ( $line = fgets( $file_handler ) ) {

				$i++;

				// case-sensitive is false by default
				if ( FALSE === $case_sensitive ) {
					$search = strtolower( $search );  //convert file and search string
					$line   = strtolower( $line );    //to lowercase
				}

				// Finds the string and store it in an array.
				if ( FALSE !== strpos( $line, $search ) )
					$line_number.= $i.",";
			}

			fclose( $file_handler );

		} else {

			return "File not exists, Please check the file path or filename";
		}

		return $line_number ? substr( $line_number, 0, -1 ) : "No match found";
	}

	/**
	 * Deletes BOM from an `UTF-8` file.
	 *
	 * @param string $file
	 * @param bool $error
	 * @return true|Error
	 */
	public static function stripBOM( $file, $error = FALSE )
	{
		if ( FALSE === ( $handle = fopen( $file, 'rb' ) ) )
			return $error ? new Error( 'Failed to open file.' ) : FALSE;

		$bytes = fread( $handle, 3 );

		if ( $bytes == pack( 'CCC', 0xef, 0xbb, 0xbf ) ) {

			fclose( $handle );

			if ( FALSE === ( $contents = file_get_contents( $file ) ) )
				return $error ? new Error( 'Failed to get file contents.' ) : FALSE;

			$contents = substr( $contents, 3 );

			if ( FALSE === file_put_contents( $file, $contents ) )
				return $error ? new Error( 'Failed to put file contents.' ) : FALSE;

		} else {

			fclose( $handle );
		}

		return TRUE;
	}

	// @REF: https://htaccessbook.com/access-control-apache-2-4/
	// @SEE: https://httpd.apache.org/docs/current/howto/access.html
	public static function htaccessProtect()
	{
		return <<<HTACCESS
<Files ~ ".*\..*">
	<IfModule mod_version.c>
		<IfVersion < 2.4>
			Order Deny,Allow
			Deny from All
		</IfVersion>
		<IfVersion >= 2.4>
			Require all denied
		</IfVersion>
	</IfModule>

	<IfModule !mod_version.c>
		<IfModule !mod_authz_core.c>
			Order Deny,Allow
			Deny from All
		</IfModule>
		<IfModule mod_authz_core.c>
			Require all denied
		</IfModule>
	</IfModule>
</Files>
HTACCESS;
	}

	public static function htaccessProtectLogs()
	{
		return <<<HTACCESS
# BEGIN PROTECT DIR
Options -Indexes

<FilesMatch "\.htaccess|debug\.log|error_log">
	<IfModule mod_version.c>
		<IfVersion < 2.4>
			Order Deny,Allow
			Deny from All
		</IfVersion>
		<IfVersion >= 2.4>
			Require all denied
		</IfVersion>
	</IfModule>

	<IfModule !mod_version.c>
		<IfModule !mod_authz_core.c>
			Order Deny,Allow
			Deny from All
		</IfModule>
		<IfModule mod_authz_core.c>
			Require all denied
		</IfModule>
	</IfModule>
</FilesMatch>
# END PROTECT DIR
HTACCESS;
	}
}

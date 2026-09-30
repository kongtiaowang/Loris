<?php
/**
 * Controls access to a document repository's user files.
 * This ensures that the file exists and the user is logged in to
 * Loris before trying to return the file to the user.
 *
 * PHP Version 7
 *
 *  @category Loris
 *  @package  Document_Repository
 *  @author   Dave MacFarlane <driusan@bic.mni.mcgill.ca>
 *  @license  Loris license
 *  @link     https://github.com/aces/Loris-Trunk
 */

$user =& User::singleton();
if (!$user->hasPermission('document_repository_view')
    && !$user->hasPermission('document_repository_delete')
) {
    header("HTTP/1.1 403 Forbidden");
    exit;
}

// Load config file and ensure paths are correct
set_include_path(
    get_include_path() . ":" .
    __DIR__ . "/../project/libraries:" .
    __DIR__ . "/../php/libraries"
);

$file = $_GET['File'];

// Ensure file exists in the document_repository table before serving.
// CVE-2026-35165: also fetch the site the document belongs to, so that the
// backend can enforce the same restrictions as the frontend.
$db     =& Database::singleton();
$record = $db->pselectRow(
    "SELECT record_id, For_site FROM document_repository WHERE "
    . "Data_dir=:dd",
    array('dd' => $file)
);

if (empty($record)) {
    error_log("ERROR: Invalid filename");
    header("HTTP/1.1 400 Bad Request");
    exit(4);
}

// CVE-2026-35165: a user may only download documents that are not
// restricted to a site, are restricted to a site they have access to, or
// if they have the access_all_profiles permission.
if (!empty($record['For_site'])
    && !$user->hasPermission('access_all_profiles')
    && !$user->hasCenter((int)$record['For_site'])
) {
    header("HTTP/1.1 403 Forbidden");
    exit;
}

$path     = __DIR__ . "/../user_uploads/$file";
$basedir  = realpath(__DIR__ . "/../user_uploads");
$realpath = realpath($path);

// Make sure the resolved path is still inside user_uploads. Data_dir may
// legitimately contain a category subdirectory, so basename() is not used.
if ($realpath === false || $basedir === false
    || strpos($realpath, rtrim($basedir, '/') . '/') !== 0
) {
    error_log("ERROR: File $path does not exist");
    header("HTTP/1.1 404 Not Found");
    exit(5);
}
$path = $realpath;

// Output file in downloadable format
header('Content-Description: File Transfer');
header('Content-Type: application/force-download');
header("Content-Transfer-Encoding: Binary");
header("Content-disposition: attachment; filename=\"" . basename($path) . "\"");
readfile($path);

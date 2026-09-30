<?php
/**
 * File to be included in AJAX scripts for the bvl_feedback panel.
 * These files should initialize a user, a candidate and a feedback object.
 *
 * These files are intended to be used at the timepoint list,
 * instrument list and on individual instruments.
 *
 * PHP version 5
 *
 * @category Behavioural
 * @package  Main
 * @author   Evan McIlroy <evanmcilroy@gmail.com>
 * @license  GPLv3 <http://www.gnu.org/licenses/gpl-3.0.en.html>
 * @link     https://www.github.com/aces/Loris-Trunk/
 */

// CVE-2026-39986: ensure the user is allowed to use the bvl_feedback
// module before any of the AJAX entry points that include this file can
// access, modify or delete feedback threads.
$user     =& User::singleton();
if (!$user->hasPermission('bvl_feedback')) {
    header("HTTP/1.1 403 Forbidden");
    header("Content-Type: text/plain");
    exit("You do not have valid permissions for this operation.");
}
$username = $user->getUsername();

if (isset($_POST['candID']) && (empty($_POST['sessionID']))) {
    $feedbackThread =& NDB_BVL_Feedback::Singleton($username, $_POST['candID']);
} elseif (isset($_POST['candID']) && isset($_POST['sessionID'])
    && (empty($_POST['commentID']))
) {
    $feedbackThread =& NDB_BVL_Feedback::Singleton(
        $username,
        $_POST['candID'],
        $_POST['sessionID']
    );
} elseif (isset($_POST['candID']) && isset($_POST['sessionID'])
    && isset($_POST['commentID'])
) {
    $feedbackThread =& NDB_BVL_Feedback::Singleton(
        $username,
        $_POST['candID'],
        $_POST['sessionID'],
        $_POST['commentID']
    );
}

<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Completed course block - displays completed courses as tiles with images.
 *
 * @package    block_completedcourse
 * @copyright  2026 Кулакова С.П.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

class block_completedcourse extends block_base {

    public function init() {
        $this->title = get_string('completedcourse', 'block_completedcourse');
    }

    public function instance_allow_multiple() {
        return true;
    }

    public function get_content() {
        global $USER, $DB, $CFG, $OUTPUT;

        if ($this->content !== null) {
            return $this->content;
        }

        $id = optional_param('id', 0, PARAM_INT);
        $user = $USER;

        // If admin and another user ID provided, show that user's courses.
        if (is_siteadmin() && $id) {
            $user = $DB->get_record('user', array('id' => $id), '*', MUST_EXIST);
        } else if ($id) {
            // Non-admin trying to access another user – deny.
            return $this->content;
        }

        $this->content = new stdClass();
        $this->content->text = '';
        $this->content->footer = '';

        // Get completed courses.
        $sql = "SELECT cc.*, c.id as courseid, c.fullname, c.shortname, c.summary
                FROM {course_completions} cc
                JOIN {course} c ON cc.course = c.id
                WHERE cc.userid = :userid AND cc.timecompleted IS NOT NULL
                ORDER BY cc.timecompleted DESC"; // Show newest first.

        $completedcourses = $DB->get_records_sql($sql, array('userid' => $user->id));

        if (empty($completedcourses)) {
            $this->content->text = get_string('nocompletedcourse', 'block_completedcourse');
            return $this->content;
        }

        // Prepare data for each course.
        $coursedata = array();
        foreach ($completedcourses as $course) {
            $courseurl = new moodle_url('/course/view.php', array('id' => $course->courseid));
            $imageurl = $this->get_course_image_url($course->courseid);
            $completiondate = userdate($course->timecompleted, get_string('strftimedate', 'core_langconfig'));

            $coursedata[] = array(
                'name' => format_string($course->fullname),
                'url' => $courseurl->out(false),
                'image' => $imageurl,
                'date' => $completiondate
            );
        }

        // Render the tiles using a template.
        $this->content->text = $OUTPUT->render_from_template('block_completedcourse/tiles', array('courses' => $coursedata));

        // Add CSS.
        $this->page->requires->css('/blocks/completedcourse/styles.css');

        return $this->content;
    }

    /**
     * Get the URL of the course image.
     *
     * @param int $courseid The course ID.
     * @return string URL of the image, or default image if none found.
     */
    private function get_course_image_url($courseid) {
        global $CFG, $DB, $OUTPUT;

        $context = context_course::instance($courseid);
        $fs = get_file_storage();

        // Look for image in the course summary files.
        $files = $fs->get_area_files($context->id, 'course', 'summary', 0, 'sortorder DESC, id ASC', false, 0, 1);
        if ($files) {
            $file = reset($files);
            $url = moodle_url::make_pluginfile_url(
                $file->get_contextid(),
                $file->get_component(),
                $file->get_filearea(),
                $file->get_itemid(),
                $file->get_filepath(),
                $file->get_filename()
            );
            return $url->out(false);
        }

        // Check overviewfiles area.
        $files = $fs->get_area_files($context->id, 'course', 'overviewfiles', 0, 'sortorder DESC, id ASC', false, 0, 1);
        if ($files) {
            $file = reset($files);
            $url = moodle_url::make_pluginfile_url(
                $file->get_contextid(),
                $file->get_component(),
                $file->get_filearea(),
                $file->get_itemid(),
                $file->get_filepath(),
                $file->get_filename()
            );
            return $url->out(false);
        }

        // Default image.
        return $OUTPUT->image_url('course_default', 'block_completedcourse')->out(false);
    }
}
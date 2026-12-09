<?php
/**
 * RSVP rules, shared by the Summary, the CSV, and the premium capacity and
 * roster code.
 *
 * Free. The whole question type is free: the three answers, guest counts and
 * the tally. What premium adds is a capacity limit, a waiting list and a roster
 * of who is coming - things that need either server-side enforcement or a
 * screen of their own.
 *
 * Nothing here touches the database or the response table; it is a pure
 * function of the rows it is handed, so the test harness can exercise it
 * directly.
 */

if (!defined('ABSPATH')) {exit;}

if (!class_exists('BPSVB_Rsvp')) {
    class BPSVB_Rsvp
    {
        /**
         * The values a response may hold.
         *
         * Fixed by the plugin rather than taken from the author's wording, so a
         * renamed answer or a translated site never splits a tally. The labels
         * live beside them in the schema.
         */
        const GOING = 'going';
        const NOT_GOING = 'not_going';
        const MAYBE = 'maybe';

        /**
         * Recorded by the server when a Going answer arrives after the event is
         * full. A visitor can never send it: it is written in place of their
         * answer, and only where a capacity is set.
         */
        const WAITLIST = 'waitlist';

        /** Answers the editor offers. */
        const CHOOSABLE = [self::GOING, self::NOT_GOING, self::MAYBE];

        /**
         * The order an organiser reads a list of people in: who is coming, who
         * is next in line, who might, who is not.
         *
         * Spelled out rather than derived from CHOOSABLE. Merging that list
         * with the waiting list repeated `going`, and array_flip() keeps the
         * last key for a repeated value, which silently ranked the people who
         * were coming below the people who were waiting for a place.
         */
        const DISPLAY_ORDER = [self::GOING, self::WAITLIST, self::MAYBE, self::NOT_GOING];

        /**
         * Where one answer sits in DISPLAY_ORDER.
         *
         * @param string $status
         * @return int Lower sorts first; anything unknown goes last.
         */
        public static function rank($status)
        {
            $at = array_search((string) $status, self::DISPLAY_ORDER, true);

            return false === $at ? count(self::DISPLAY_ORDER) : (int) $at;
        }

        /** Guests allowed per response when the question does not say. */
        const DEFAULT_MAX_GUESTS = 10;

        /**
         * The RSVP questions in a schema.
         *
         * @param array[] $questions Schema entries.
         * @return array[] Only the RSVP ones, in survey order.
         */
        public static function fields($questions)
        {
            $found = [];

            foreach ((array) $questions as $question) {
                if ('rsvp' === (string) ($question['type'] ?? '')) {
                    $found[] = $question;
                }
            }

            return $found;
        }

        /**
         * The question that says who someone is.
         *
         * @param array[] $questions Schema entries.
         * @return string Id of the first email question, or '' when none.
         */
        public static function identityField($questions)
        {
            foreach ((array) $questions as $question) {
                if ('email' === (string) ($question['type'] ?? '') && '' !== (string) ($question['id'] ?? '')) {
                    return (string) $question['id'];
                }
            }

            return '';
        }

        /**
         * Largest guest count one response may contribute.
         *
         * @param array $question Schema entry.
         * @return int
         */
        public static function maxGuests($question)
        {
            $ceiling = isset($question['maxGuests']) ? (int) $question['maxGuests'] : self::DEFAULT_MAX_GUESTS;

            /**
             * Filters the guest ceiling for one RSVP question.
             *
             * @param int   $ceiling
             * @param array $question Schema entry.
             */
            return max(0, (int) apply_filters('bpsvb_rsvp_max_guests', $ceiling, $question));
        }

        /**
         * How many attendees the event can hold.
         *
         * This plugin has no seat limits: an event is open to everyone who
         * answers. Capacity and the waiting list are part of Survey Form Block
         * Pro, a separate download, which supplies the number through this
         * filter.
         *
         * @param array $question Schema entry.
         * @return int Seats, or PHP_INT_MAX for no limit.
         */
        public static function capacity($question)
        {
            /**
             * Filters an RSVP question's capacity.
             *
             * @param int   $capacity Seats, or PHP_INT_MAX for no limit.
             * @param array $question Schema entry.
             */
            return (int) apply_filters('bpsvb_rsvp_capacity', PHP_INT_MAX, $question);
        }

        /**
         * What happens once the event is full: 'waitlist' or 'close'.
         *
         * @param array $question Schema entry.
         * @return string
         */
        public static function whenFull($question)
        {
            $mode = isset($question['capacityFull']) ? (string) $question['capacityFull'] : 'waitlist';

            return 'close' === $mode ? 'close' : 'waitlist';
        }

        /**
         * Reads one response's RSVP.
         *
         * @param array  $answers  One response.
         * @param array  $question Schema entry.
         * @return array{status: string, guests: int} Status is '' when unanswered.
         */
        public static function read($answers, $question)
        {
            $id = (string) $question['id'];
            $answers = (array) $answers;
            $status = isset($answers[$id]) && is_scalar($answers[$id]) ? trim((string) $answers[$id]) : '';

            if ('' === $status) {
                return ['status' => '', 'guests' => 0];
            }

            // Nothing validates a submission on the way in, so the ceiling is
            // applied at read time rather than trusted.
            $guests = max(0, min(self::maxGuests($question), (int) ($answers[$id . '_g'] ?? 0)));

            return ['status' => $status, 'guests' => $guests];
        }

        /**
         * Who is coming, counted once per person.
         *
         * Rows arrive oldest first - forEachResponse() pages by `id ASC` - so
         * "the newest RSVP wins" is last-write-wins on a single forward pass.
         * That is deliberately not a created_at comparison, which would be a
         * coin toss between two rows stored in the same second.
         *
         * A blank or malformed address is its own person. Collapsing every such
         * row under one key would, on a form where the email question is
         * optional, report a whole event as a single attendee.
         *
         * @param array    $question  Schema entry for the RSVP field.
         * @param array[]  $rows      Each: created_at, answers. Oldest first.
         * @param array[]  $questions Every schema entry, to find the identity.
         * @param string[] $carry     Field ids whose answers are kept on each
         *                            roster entry, so a caller that needs more
         *                            than the count - the attendee list wants a
         *                            name - does not run the dedupe a second
         *                            time and risk disagreeing with this one.
         * @return array roster, counts, people, going, guests, attendees,
         *               waitlisted, answered, deduped.
         */
        public static function tally($question, $rows, $questions, $carry = [])
        {
            $emailId = self::identityField($questions);
            $roster = [];
            $answered = 0;
            $anonymous = 0;

            foreach ((array) $rows as $row) {
                $answers = (array) ($row['answers'] ?? []);
                $read = self::read($answers, $question);

                if ('' === $read['status']) {
                    continue;
                }

                $answered++;

                $email = ('' !== $emailId && isset($answers[$emailId]) && is_scalar($answers[$emailId]))
                    ? strtolower(trim((string) $answers[$emailId]))
                    : '';

                $known = ('' !== $email && is_email($email));
                $key = $known ? 'e:' . $email : 'r:' . $anonymous++;

                $kept = [];

                foreach ((array) $carry as $field) {
                    $value = isset($answers[$field]) ? $answers[$field] : '';
                    $kept[$field] = is_scalar($value) ? (string) $value : '';
                }

                $roster[$key] = [
                    'status' => $read['status'],
                    'guests' => $read['guests'],
                    'email' => $known ? $email : '',
                    'at' => (string) ($row['created_at'] ?? ''),
                    'carry' => $kept,
                ];
            }

            $counts = [];
            $going = 0;
            $guests = 0;

            foreach ($roster as $person) {
                $status = $person['status'];
                $counts[$status] = isset($counts[$status]) ? $counts[$status] + 1 : 1;

                if (self::GOING === $status) {
                    $going++;
                    // Guests ride on "going" only. Counting them under any other
                    // answer is how a head count gains people who said no, and
                    // the commonest way a superseded reply leaks back in.
                    $guests += $person['guests'];
                }
            }

            return [
                'roster' => $roster,
                'counts' => $counts,
                'people' => count($roster),
                'going' => $going,
                'guests' => $guests,
                'attendees' => $going + $guests,
                'waitlisted' => isset($counts[self::WAITLIST]) ? $counts[self::WAITLIST] : 0,
                'answered' => $answered,
                'deduped' => '' !== $emailId,
            ];
        }
    }
}

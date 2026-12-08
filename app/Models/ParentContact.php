<?php
/**
 * Helps a teacher reach a flagged student's parent or guardian: a plain Bangla message built from the
 * student's flags (a fixed template, no AI), and sms:/WhatsApp/tel: links that open on the teacher's own phone.
 * The app never sends anything itself.
 */
class ParentContact
{
    public const CALL_SCRIPT = [
        'Say who you are and why you are calling. Two or three minutes is enough.',
        'Start with one good thing about the student.',
        'Say the concern plainly, using the numbers on this card.',
        'Ask what is in the way: time, phone or internet, chores, health, money.',
        'Agree one small next step, and say when you will check again.',
        'Log the call below as "Contacted a parent or guardian".',
    ];

    /** Bangladesh mobile number as 01XXXXXXXXX (accepts +880 / 880 and spaces or dashes), else null. */
    public static function normalize(string $phone): ?string
    {
        return preg_match('/^(?:\+?88)?(01[3-9]\d{8})$/', preg_replace('/[\s-]+/', '', $phone), $m) ? $m[1] : null;
    }

    /** One Bangla sentence per flag, using the numbers from the class-progress row. */
    public static function message(array $s, string $course, string $teacher): string
    {
        $n = fn($v) => strtr((string)$v, ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯']);
        $name = $s['name'];
        $lines = [];
        foreach ($s['flags'] as [, , $kind]) {
            $lines[] = match ($kind) {
                'never'    => "{$name} এখনও কোর্সটি একবারও খোলেনি।",
                'inactive' => "{$name} গত {$n($s['idle_days'])} দিন কোর্সে আসেনি।",
                'low'      => "সাম্প্রতিক যাচাইয়ে {$name}-এর গড় নম্বর {$n($s['avg_score'])}%।",
                'behind'   => "{$name} ক্লাসের অন্যদের চেয়ে পিছিয়ে আছে ({$n($s['completion'])}% পড়া শেষ)।",
                'missed'   => "{$name} {$n($s['missed'])}টি অ্যাসাইনমেন্ট জমা দেয়নি।",
                default    => '',
            };
        }
        return "সম্মানিত অভিভাবক, আমি {$teacher}, \"{$course}\" কোর্সের শিক্ষক। " . implode(' ', array_filter($lines))
            . " অনুগ্রহ করে {$name}-এর সাথে একটু কথা বলবেন। কোনো সমস্যা থাকলে আমাকে জানাবেন, আমরা একসাথে সাহায্য করতে পারব। ধন্যবাদ।";
    }

    /** Links that open the teacher's own SMS app, WhatsApp or dialer with the number (and message) filled in. */
    public static function links(string $phone, string $message): array
    {
        $intl = '880' . substr($phone, 1);
        return [
            'sms' => 'sms:+' . $intl . '?body=' . rawurlencode($message),
            'whatsapp' => 'https://wa.me/' . $intl . '?text=' . rawurlencode($message),
            'call' => 'tel:+' . $intl,
        ];
    }
}

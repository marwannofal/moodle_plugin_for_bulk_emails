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

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'الإرسال الجماعي للبريد (TurboSMTP)';

$string['send'] = 'إرسال بريد';
$string['emaillog'] = 'سجل البريد';
$string['campaigns'] = 'الحملات';
$string['campaign'] = 'حملة';
$string['newcampaign'] = 'حملة جديدة';

$string['source'] = 'مصدر المستلمين';
$string['source_excel'] = 'رفع ملف Excel/CSV';
$string['source_course'] = 'جميع مستخدمي المقرر';
$string['source_group'] = 'مجموعة داخل مقرر';
$string['source_site'] = 'جميع مستخدمي الموقع';

$string['excelfile'] = 'ملف Excel/CSV';
$string['courseid'] = 'رقم المقرر (Course ID)';
$string['groupid'] = 'رقم المجموعة (Group ID)';

$string['subject'] = 'الموضوع';
$string['fromemail'] = 'بريد المرسل';
$string['fromname'] = 'اسم المرسل';
$string['replyto'] = 'الرد إلى (Reply-to)';
$string['textcontent'] = 'المحتوى النصّي (Plain-text)';
$string['htmlcontent'] = 'محتوى HTML';

$string['createsend'] = 'إضافة للإرسال (Queue)';
$string['queued'] = 'مُجدول';
$string['sending'] = 'جارٍ الإرسال';
$string['completed'] = 'مكتمل';
$string['failed'] = 'فشل';

$string['status'] = 'الحالة';
$string['total'] = 'الإجمالي';
$string['sent'] = 'تم الإرسال';
$string['delivered'] = 'تم التسليم';
$string['bounced'] = 'مرتد (Bounce)';
$string['dropped'] = 'مرفوض (Dropped)';
$string['deferred'] = 'مؤجّل (Deferred)';
$string['opened'] = 'تم الفتح';
$string['clicked'] = 'تم النقر';
$string['unsubscribed'] = 'إلغاء الاشتراك';
$string['reported'] = 'بلاغ سبام';
$string['error'] = 'خطأ';

$string['settings'] = 'الإعدادات';
$string['consumerkey'] = 'مفتاح TurboSMTP (Consumer Key)';
$string['consumersecret'] = 'السرّ (Consumer Secret)';
$string['baseurl'] = 'رابط TurboSMTP الأساسي';
$string['baseurl_desc'] = 'استخدم https://api.turbo-smtp.com/api/v2 (أو أوروبا: https://api.eu.turbo-smtp.com/api/v2).';
$string['webhooktoken'] = 'رمز Webhook';
$string['webhooktoken_desc'] = 'رمز سرّي مشترك يتم التحقق منه عبر webhook.php?token=...';
$string['respectemailstop'] = 'احترام إعداد إيقاف البريد للمستخدم';
$string['respectemailstop_desc'] = 'إذا كان مفعّلًا، سيتم تجاوز المستخدمين الذين لديهم emailstop=1.';
$string['batchsize'] = 'حجم الدفعة (Batch size)';
$string['batchsize_desc'] = 'عدد المستلمين الذين يتم إرسالهم في كل تشغيل لمهمة adhoc.';
$string['maxattempts'] = 'الحد الأقصى للمحاولات لكل مستلم';
$string['maxattempts_desc'] = 'كم مرة يمكن إعادة محاولة الإرسال لمستلم فشل الإرسال إليه.';
$string['logretentiondays'] = 'مدة الاحتفاظ بالسجل (بالأيام)';
$string['logretentiondays_desc'] = 'كم يوم يتم الاحتفاظ بسجلات المستلمين/الأحداث.';

$string['throttlems'] = 'التأخير بين الرسائل (ms)';
$string['throttlems_desc'] = 'تأخير بين كل بريد وبريد (بالمللي ثانية). مثال: 100 = 10 رسائل/ثانية.';

$string['inlinebatch'] = 'دفعة فورية (Inline batch)';
$string['inlinebatch_desc'] = 'عدد الرسائل التي يتم إرسالها مباشرة بعد الضغط على "إرسال".';

$string['inlineseconds'] = 'الحد الأقصى للوقت الفوري (ثواني)';
$string['inlineseconds_desc'] = 'أقصى وقت (بالثواني) يتم استهلاكه للإرسال الفوري داخل نفس طلب الويب.';

$string['enableunsubscribe'] = 'تفعيل إلغاء الاشتراك بنقرة واحدة';
$string['enableunsubscribe_desc'] = 'يضيف ترويسات List-Unsubscribe + one-click ويُوفّر endpoint: /local/bulksmtp/unsubscribe.php. مُوصى به لتحسين وصول البريد (deliverability).';

$string['unsubscribesecret'] = 'سرّ إلغاء الاشتراك';
$string['unsubscribesecret_desc'] = 'سرّ يُستخدم لتوقيع روابط إلغاء الاشتراك. ضع قيمة طويلة وعشوائية.';


$string['transportmode'] = 'نمط الإرسال';
$string['transportmode_desc'] = 'استخدم مهام مودل الخلفية أو عمال RabbitMQ للإرسال الجماعي.';
$string['transportmode_moodle'] = 'مهام مودل الخلفية';
$string['transportmode_rabbitmq'] = 'عمال RabbitMQ';
$string['rabbitmqsettings'] = 'إعدادات RabbitMQ';
$string['rabbitmqsettings_desc'] = 'تُستخدم فقط عند اختيار RabbitMQ كنمط إرسال.';
$string['rabbitmqhost'] = 'خادم RabbitMQ';
$string['rabbitmqhost_desc'] = 'اسم المضيف أو عنوان IP لخادم RabbitMQ.';
$string['rabbitmqport'] = 'منفذ RabbitMQ';
$string['rabbitmqport_desc'] = 'منفذ AMQP الافتراضي هو 5672.';
$string['rabbitmquser'] = 'اسم مستخدم RabbitMQ';
$string['rabbitmquser_desc'] = 'اسم مستخدم AMQP الذي سيستخدمه الناشر والعمال.';
$string['rabbitmqpassword'] = 'كلمة مرور RabbitMQ';
$string['rabbitmqpassword_desc'] = 'كلمة مرور AMQP التي سيستخدمها الناشر والعمال.';
$string['rabbitmqvhost'] = 'المضيف الافتراضي RabbitMQ';
$string['rabbitmqvhost_desc'] = 'عادة يكون / ما لم تنشئ vhost مخصصاً.';
$string['rabbitmqqueue'] = 'طابور RabbitMQ';
$string['rabbitmqqueue_desc'] = 'اسم طابور دائم يحتفظ بمهام المستلمين.';
$string['rabbitmqprefetch'] = 'قيمة prefetch لـ RabbitMQ';
$string['rabbitmqprefetch_desc'] = 'عدد الرسائل التي يمكن لكل عامل حجزها دفعة واحدة.';
$string['rabbitmqpublishbatch'] = 'دفعة نشر RabbitMQ';
$string['rabbitmqpublishbatch_desc'] = 'عدد معرفات المستلمين التي يتم جلبها من قاعدة البيانات في كل دفعة نشر.';
$string['rabbitmqtimeout'] = 'مهلة RabbitMQ';
$string['rabbitmqtimeout_desc'] = 'مهلة الاتصال والقراءة/الكتابة بالثواني.';
$string['rabbitmqheartbeat'] = 'نبض RabbitMQ';
$string['rabbitmqheartbeat_desc'] = 'نبض AMQP بالثواني. استخدم 0 لتعطيله.';
$string['queuedrabbitmq'] = 'تمت إضافة الحملة إلى RabbitMQ. شغّل عدة عمال للإرسال بشكل متوازٍ.';

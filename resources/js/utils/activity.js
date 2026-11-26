// Ikon Bootstrap Icons untuk tiap jenis aktivitas.
const icons = {
    'auth.login': 'box-arrow-in-right',
    'account.created': 'person-plus',
    'account.updated': 'pencil-square',
    'account.activated': 'toggle-on',
    'account.deactivated': 'toggle-off',
    'account.password_reset': 'key',
    'account.deleted': 'trash',
    'account.imported': 'file-earmark-spreadsheet',
    'student.teacher_assigned': 'diagram-2',
    'profile.updated': 'person-gear',
    'profile.password_changed': 'shield-lock',
    'profile.photo_updated': 'image',
    'profile.photo_deleted': 'image',
    'package.created': 'journal-plus',
    'package.updated': 'journal-check',
    'package.activated': 'toggle-on',
    'package.deactivated': 'toggle-off',
    'package.deleted': 'journal-x',
    'assignment.created': 'send',
    'assignment.updated': 'calendar-check',
    'assignment.deleted': 'send-x',
    'assignment.students_added': 'person-plus',
    'assignment.student_cancelled': 'person-dash',
};

export const activityIcon = (action) => icons[action] ?? 'activity';

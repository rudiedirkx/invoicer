<?php

const DB_FILE = __DIR__ . '/db/invoicer.sqlite3';

const INVOICER_CURRENCY = '$';
const INVOICER_LOCALE = 'en';

const INVOICER_SMTP_HOST = 'smtp.example.com';
const INVOICER_SMTP_PORT = 465; // 465 = TLS, 587 = STARTTLS
const INVOICER_SMTP_USER = 'invoices@example.com';
const INVOICER_SMTP_PASS = '';
const INVOICER_MAIL_BCC = '';
const INVOICER_MAIL_LOG = __DIR__ . '/db/sent-%s.log';

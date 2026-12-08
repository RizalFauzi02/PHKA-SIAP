<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= $title; ?> - SIAP</title>

    <link rel="shortcut icon" href="<?php echo base_url('assets/app-assets/img/logo.png'); ?>">

    <!-- Global stylesheets -->
    <link href="https://fonts.googleapis.com/css?family=Roboto:400,300,100,500,700,900" rel="stylesheet" type="text/css">
    <link href="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/css/icons/icomoon/styles.min.css" rel="stylesheet" type="text/css">
    <link href="<?= base_url('assets/app-assets/Bootstrap 4/Template/layout_1/LTR/default/full/') ?>assets/css/bootstrap.min.css" rel="stylesheet" type="text/css">
    <link href="<?= base_url('assets/app-assets/Bootstrap 4/Template/layout_1/LTR/default/full/') ?>assets/css/bootstrap_limitless.min.css" rel="stylesheet" type="text/css">
    <link href="<?= base_url('assets/app-assets/Bootstrap 4/Template/layout_1/LTR/default/full/') ?>assets/css/layout.min.css" rel="stylesheet" type="text/css">
    <link href="<?= base_url('assets/app-assets/Bootstrap 4/Template/layout_1/LTR/default/full/') ?>assets/css/components.min.css" rel="stylesheet" type="text/css">
    <link href="<?= base_url('assets/app-assets/Bootstrap 4/Template/layout_1/LTR/default/full/') ?>assets/css/colors.min.css" rel="stylesheet" type="text/css">
    <!-- /global stylesheets -->

    <style>
        .spt-notification-dropdown {
            width: 360px;
            max-width: calc(100vw - 30px);
            max-height: 420px;
            overflow-y: auto;
        }

        .spt-notification-nav {
            position: relative;
        }

        .spt-notification-nav .no-caret::after {
            display: none;
        }

        .spt-notification-link {
            display: block !important;
            white-space: normal;
            border-bottom: 1px solid #eee;
        }

        .spt-notification-message,
        .spt-notification-time {
            display: block !important;
            width: 100%;
        }

        .spt-notification-title {
            width: 100%;
            font-size: 15px;
            font-weight: 600;
            line-height: 1.35;
        }

        .spt-notification-message {
            margin-top: .25rem;
            font-size: 14px;
            line-height: 1.4;
        }

        .spt-notification-time {
            margin-top: .35rem;
            font-size: 13px;
            line-height: 1.35;
        }

        .spt-notification-link:last-child {
            border-bottom: 0;
        }

        .spt-notification-link.is-unread {
            background: #f0f7ff;
        }

        .spt-notification-empty {
            white-space: normal;
        }
    </style>

    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="<?= base_url('assets/app-assets/'); ?>sweetalert2/dist/notiflix-2.6.0.min.css">
    <script src="<?= base_url('assets/app-assets/'); ?>sweetalert2/dist/notiflix-2.6.0.min.js"></script>
    <script src="<?= base_url('assets/app-assets/'); ?>sweetalert2/dist/sweetalert2.all.js"></script>
    <!-- /SweetAlert2 -->

    <!-- Core JS files -->
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/main/jquery.min.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/main/bootstrap.bundle.min.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/loaders/blockui.min.js"></script>
    <!-- /core JS files -->

    <!-- Theme JS files -->
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/visualization/d3/d3.min.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/visualization/d3/d3_tooltip.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/forms/styling/switchery.min.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/forms/selects/bootstrap_multiselect.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/ui/moment/moment.min.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/pickers/daterangepicker.js"></script>

    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template/layout_1/LTR/default/full/') ?>assets/js/app.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/demo_pages/dashboard.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/media/fancybox.min.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/demo_pages/content_cards_content.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/forms/selects/select2.min.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/forms/styling/uniform.min.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/demo_pages/form_layouts.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/pickers/anytime.min.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/pickers/pickadate/picker.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/pickers/pickadate/picker.date.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/pickers/pickadate/picker.time.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/pickers/pickadate/legacy.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/notifications/jgrowl.min.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/forms/styling/switch.min.js"></script>
    <!-- /theme JS files -->

    <!-- CUSTOM -->
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/demo_pages/form_checkboxes_radios.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/demo_pages/picker_date.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/tables/datatables/datatables.min.js"></script>
    <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/plugins/custom/admin.js"></script>
    <script src="<?= base_url('assets/js') ?>/custom.js"></script>
    <!-- <script src="<?= base_url('assets/app-assets/Bootstrap 4/Template') ?>/global_assets/js/demo_pages/datatables_basic.js"></script> -->


    <!-- /Custom -->

</head>

<body>

    <!-- Main navbar -->
    <div class="navbar navbar-expand-md navbar-dark">
        <div class="navbar-brand d-flex align-items-center">
            <a href="#" class="d-inline-block">
                <!-- <img src="<?= base_url('assets/app-assets/img/logo-bg.png') ?>" alt=""> -->
            </a>
            <h5 class="ml-2 font-weight-bold mb-0">SIAP - PHKA</h5>
        </div>



        <div class="d-md-none">
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbar-mobile">
                <i class="icon-tree5"></i>
            </button>
            <button class="navbar-toggler sidebar-mobile-main-toggle" type="button">
                <i class="icon-paragraph-justify3"></i>
            </button>
        </div>

        <div class="collapse navbar-collapse" id="navbar-mobile">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a href="#" class="navbar-nav-link sidebar-control sidebar-main-toggle d-none d-md-block">
                        <i class="icon-paragraph-justify3"></i>
                    </a>
                </li>
            </ul>

            <span class="badge bg-dark ml-md-3 mr-md-auto" id="realTimeClock" style="font-size: 1.2rem; padding: 10px 15px; display: inline-block;">Loading...</span>


            <ul class="navbar-nav align-items-md-center">
                <li class="nav-item dropdown mr-md-2 spt-notification-nav">
                    <a href="#" class="navbar-nav-link dropdown-toggle no-caret" data-toggle="dropdown" aria-label="Notifikasi SPT" aria-haspopup="true" aria-expanded="false">
                        <i class="icon-bell3"></i>
                        <span id="sptNavbarNotificationCount" class="badge badge-danger badge-pill position-absolute" style="display: none; top: 4px; right: 0;">0</span>
                    </a>
                    <div id="sptNavbarNotificationDropdown" class="dropdown-menu dropdown-menu-right spt-notification-dropdown p-0">
                        <div class="dropdown-item-text font-weight-semibold border-bottom">Notifikasi SPT</div>
                        <div id="sptNavbarNotificationList">
                            <div class="dropdown-item-text text-muted spt-notification-empty">Tidak ada notifikasi baru.</div>
                        </div>
                    </div>
                </li>
                <li class="nav-item dropdown dropdown-user">
                    <a href="#" class="navbar-nav-link d-flex align-items-center dropdown-toggle" data-toggle="dropdown">
                        <!-- <img src="<?= base_url('assets/app-assets/img/profile/') . $profile['profile']; ?>" class="rounded-circle mr-2" height="34" alt=""> -->
                        <span> <?php if ($_SESSION['is_role'] == 1) {
                                    echo "Superadmin";
                                } elseif ($_SESSION['is_role'] == 2) {
                                    echo "Admin";
                                } elseif ($_SESSION['is_role'] == 3) {
                                    echo "Perawat";
                                } elseif ($_SESSION['is_role'] == 4) {
                                    echo "Farmasi";
                                } elseif ($_SESSION['is_role'] == 5) {
                                    echo "Manajemen";
                                } ?></span>
                    </a>

                    <div class="dropdown-menu dropdown-menu-right">
                        <!-- <a href="#" class="dropdown-item"><i class="icon-user-plus"></i> My profile</a>
                        <a href="#" class="dropdown-item"><i class="icon-coins"></i> My balance</a>
                        <a href="#" class="dropdown-item"><i class="icon-comment-discussion"></i> Messages <span class="badge badge-pill bg-blue ml-auto">58</span></a>
                        <div class="dropdown-divider"></div>
                        <a href="#" class="dropdown-item"><i class="icon-cog5"></i> Account settings</a> -->
                        <a href="<?= base_url('auth/logout'); ?>" class="dropdown-item"><i class="icon-exit"></i> Logout</a>
                    </div>
                </li>
            </ul>
        </div>
    </div>
    <!-- /main navbar -->

    <audio id="sptNotificationSound" preload="auto">
        <source src="<?= base_url('assets/app-assets/notif.mp3'); ?>" type="audio/mpeg">
    </audio>

    <script>
        $(function() {
            var shownSptNotificationIds = {};
            var lastSptNotificationSoundAt = 0;
            var sptNotificationSoundInterval = 5 * 1000;
            var sptNotificationUrls = {
                unread: '<?= base_url('spt_notifications/unread'); ?>',
                markRead: '<?= base_url('spt_notifications/mark_read'); ?>',
                spt: '<?= base_url('spt'); ?>'
            };

            function playSptNotificationSoundIfNeeded(unreadCount) {
                if (unreadCount < 1) {
                    lastSptNotificationSoundAt = 0;
                    return;
                }

                var now = Date.now();
                if (lastSptNotificationSoundAt > 0 && now - lastSptNotificationSoundAt < sptNotificationSoundInterval) {
                    return;
                }

                var sound = document.getElementById('sptNotificationSound');
                if (!sound) {
                    return;
                }

                lastSptNotificationSoundAt = now;
                sound.currentTime = 0;
                var playAttempt = sound.play();
                if (playAttempt && typeof playAttempt.catch === 'function') {
                    playAttempt.catch(function() {
                        // Autoplay dapat diblokir browser sebelum ada interaksi user.
                    });
                }
            }

            function formatSptNotificationDate(value) {
                if (!value) {
                    return 'Waktu tidak diketahui';
                }

                var date = new Date(String(value).replace(' ', 'T'));
                if (isNaN(date.getTime())) {
                    return 'Waktu tidak diketahui';
                }

                var seconds = Math.floor((Date.now() - date.getTime()) / 1000);
                if (seconds < 60) {
                    return 'Baru saja';
                }

                var minutes = Math.floor(seconds / 60);
                if (minutes < 60) {
                    return minutes + ' menit yang lalu';
                }

                var hours = Math.floor(minutes / 60);
                if (hours < 24) {
                    return hours + ' jam yang lalu';
                }

                var days = Math.floor(hours / 24);
                if (days === 1) {
                    return 'Kemarin';
                }

                if (days < 7) {
                    return days + ' hari yang lalu';
                }

                return date.toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric'
                });
            }

            function updateSptNotificationTimes() {
                $('#sptNavbarNotificationList .spt-notification-link').each(function() {
                    var item = $(this);
                    item.find('.spt-notification-time').text(
                        formatSptNotificationDate(item.attr('data-created-at'))
                    );
                });
            }

            function updateSptNotificationBadge(count) {
                var badge = $('#sptNavbarNotificationCount');
                badge.text(count > 99 ? '99+' : count);
                badge.toggle(count > 0);
            }

            function getSptNotificationIcon(eventType) {
                var icons = {
                    spt_baru: { name: 'icon-book', color: 'text-primary' },
                    spt_acc: { name: 'icon-checkmark-circle', color: 'text-success' },
                    spt_follow_up: { name: 'icon-checkmark-circle', color: 'text-success' },
                    catatan_baru: { name: 'icon-comments', color: 'text-info' },
                    catatan_diubah: { name: 'icon-pencil', color: 'text-warning' },
                    catatan_dihapus: { name: 'icon-trash', color: 'text-danger' }
                };

                return icons[eventType] || { name: 'icon-bell3', color: 'text-secondary' };
            }

            function renderSptNotifications(notifications) {
                var list = $('#sptNavbarNotificationList');
                list.empty();

                if (!notifications.length) {
                    list.append('<div class="dropdown-item-text text-muted spt-notification-empty">Tidak ada notifikasi baru.</div>');
                    return;
                }

                notifications.forEach(function(notification) {
                    var item = $('<a href="#" class="dropdown-item spt-notification-link is-unread"></a>');
                    var icon = getSptNotificationIcon(notification.event_type);
                    var titleRow = $('<div class="d-flex align-items-center spt-notification-title"></div>');
                    item.attr('data-notification-id', notification.id_notifikasi);
                    item.attr('data-spt-id', notification.id_spt);
                    item.attr('data-event-type', notification.event_type || '');
                    item.attr('data-event-key', notification.event_key || '');
                    item.attr('data-created-at', notification.created_at || '');
                    titleRow.append($('<i class="mr-2"></i>').addClass(icon.name).addClass(icon.color));
                    titleRow.append($('<strong class="d-block"></strong>').text(notification.title || 'Notifikasi SPT'));
                    item.append(titleRow);
                    var messageRow = $('<span class="small spt-notification-message"></span>');
                    if (
                        notification.event_type === 'catatan_baru'
                        || notification.event_type === 'spt_acc'
                        || notification.event_type === 'spt_follow_up'
                        || notification.event_type === 'spt_edit_access'
                        || notification.event_type === 'spt_patient_revision_access'
                        || notification.event_type === 'spt_patient_revision_completed'
                    ) {
                        messageRow.text(notification.message || 'Ada perubahan pada SPT.');
                    } else if (notification.event_type === 'spt_baru') {
                        messageRow.append(document.createTextNode('Data SPT baru ditambahkan oleh: '));
                        messageRow.append($('<strong></strong>').text(notification.notification_nama_perawat || 'tidak diketahui'));
                        messageRow.append(document.createTextNode(' - '));
                        messageRow.append($('<strong></strong>').text(notification.notification_actor_name || 'user'));
                    } else if (notification.event_type === 'catatan_diubah' || notification.event_type === 'catatan_dihapus') {
                        messageRow.text(
                            (notification.message || 'Catatan SPT diperbarui')
                            + ' pada pasien: '
                            + (notification.notification_patient_name || 'tidak diketahui')
                        );
                    } else {
                        messageRow.text(notification.message || 'Ada perubahan pada SPT.');
                    }
                    item.append(messageRow);
                    item.append($('<small class="text-muted d-block mt-1 spt-notification-time"></small>').text(formatSptNotificationDate(notification.created_at)));
                    list.append(item);
                });
            }

            function pollSptNotifications() {
                $.ajax({
                    url: sptNotificationUrls.unread,
                    type: 'GET',
                    dataType: 'json',
                    cache: false
                }).done(function(response) {
                    if (!response.success) {
                        return;
                    }

                    var notifications = response.notifications || [];
                    updateSptNotificationBadge(notifications.length);
                    renderSptNotifications(notifications);
                    updateSptNotificationTimes();
                    playSptNotificationSoundIfNeeded(notifications.length);

                    notifications.forEach(function(notification) {
                        shownSptNotificationIds[notification.id_notifikasi] = true;
                    });
                });
            }

            function getSptNotificationTarget(item) {
                var eventType = item.attr('data-event-type') || '';
                var eventKey = String(item.attr('data-event-key') || '');
                var parts = eventKey.split(':');
                var target = {
                    idSpt: item.attr('data-spt-id') || '',
                    eventType: eventType,
                    idCatatan: ''
                };

                if (eventType.indexOf('catatan_') === 0) {
                    if (parts[1] === 'catatan') {
                        target.idCatatan = parts[2] || '';
                    } else if (parts[3]) {
                        target.idCatatan = parts[3];
                    }
                }

                return target;
            }

            $('#sptNavbarNotificationList').on('click', '.spt-notification-link', function(e) {
                e.preventDefault();

                var item = $(this);
                var notificationId = item.data('notification-id');
                var target = getSptNotificationTarget(item);
                var onSptPage = /\/spt(?:\/|$)/i.test(window.location.pathname)
                    && !/\/spt_notifications(?:\/|$)/i.test(window.location.pathname);

                $.ajax({
                    url: sptNotificationUrls.markRead,
                    type: 'POST',
                    dataType: 'json',
                    data: { id_notifikasi: notificationId }
                }).always(function() {
                    if (onSptPage && typeof window.focusSptNotification === 'function') {
                        window.focusSptNotification(target);
                        return;
                    }

                    var targetUrl = sptNotificationUrls.spt
                        + '?id_spt=' + encodeURIComponent(target.idSpt)
                        + '&event_type=' + encodeURIComponent(target.eventType);

                    if (target.idCatatan) {
                        targetUrl += '&id_catatan=' + encodeURIComponent(target.idCatatan);
                    }

                    window.location.href = targetUrl;
                });
            });

            $('.spt-notification-nav').on('show.bs.dropdown', function() {
                updateSptNotificationTimes();
            });

            pollSptNotifications();
            window.setInterval(pollSptNotifications, 5000);
        });
    </script>

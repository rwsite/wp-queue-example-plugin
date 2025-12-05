/**
 * WP-Queue Demo JavaScript
 * Handles job execution, cron management, and status monitoring
 * Supports tabs: Queue Only, Cron Only, Mixed
 */

(function ($) {
    'use strict';

    // Track active jobs for status monitoring
    const activeJobs = new Map();

    $(document).ready(function () {
        initializeDemo();
    });

    function initializeDemo() {
        // Add entrance animations to cards
        animateCardsEntrance();

        // Bind click handlers for queue-only run buttons
        $('.wp-queue-demo-run-btn:not([data-action])').on('click', function (e) {
            e.preventDefault();
            const $btn = $(this);
            const jobType = $btn.data('job-type');

            addRippleEffect($btn, e);
            runJob(jobType, $btn);
        });

        // Bind click handlers for cron control buttons
        $('.wp-queue-demo-cron-controls .wp-queue-demo-run-btn').on('click', function (e) {
            e.preventDefault();
            const $btn = $(this);
            const jobType = $btn.data('job-type');
            const action = $btn.data('action');

            addRippleEffect($btn, e);

            switch (action) {
                case 'run':
                    runJob(jobType, $btn);
                    break;
                case 'schedule':
                    scheduleJob(jobType, $btn);
                    break;
                case 'unschedule':
                    unscheduleJob(jobType, $btn);
                    break;
            }
        });

        // Refresh logs button with animation
        $('#refresh-logs').on('click', function () {
            const $btn = $(this);
            $btn.addClass('refreshing');
            refreshLogs().always(function () {
                setTimeout(() => $btn.removeClass('refreshing'), 500);
            });
        });

        // Auto-refresh logs every 5 seconds
        setInterval(refreshLogs, 5000);

        // Auto-refresh cron status every 10 seconds
        setInterval(refreshCronStatus, 10000);

        // Add hover effects to cards
        $('.wp-queue-demo-card').on('mouseenter', function () {
            $(this).addClass('card-hover');
        }).on('mouseleave', function () {
            $(this).removeClass('card-hover');
        });

        // Initial cron status refresh
        refreshCronStatus();
    }

    /**
     * Animate cards entrance with stagger effect
     */
    function animateCardsEntrance() {
        $('.wp-queue-demo-card').each(function (index) {
            const $card = $(this);
            $card.css({
                opacity: 0,
                transform: 'translateY(20px)'
            });

            setTimeout(function () {
                $card.css({
                    transition: 'all 0.4s ease-out',
                    opacity: 1,
                    transform: 'translateY(0)'
                });
            }, 100 + (index * 80));
        });
    }

    /**
     * Add ripple effect to button
     */
    function addRippleEffect($btn, e) {
        const $ripple = $('<span class="btn-ripple"></span>');
        const btnOffset = $btn.offset();
        const x = e.pageX - btnOffset.left;
        const y = e.pageY - btnOffset.top;

        $ripple.css({
            left: x + 'px',
            top: y + 'px'
        });

        $btn.append($ripple);

        setTimeout(() => $ripple.remove(), 600);
    }

    function runJob(jobType, button) {
        const originalText = button.text();
        const $card = button.closest('.wp-queue-demo-card');
        const statusContainer = $(`#status-${jobType}`);

        // Add loading class to card
        $card.addClass('job-running');

        // Disable button and show loading with animation
        button.prop('disabled', true)
            .addClass('loading')
            .html('<span class="spinner"></span>Processing...');

        // Update status with animation
        updateStatus(statusContainer, 'running', 'Running...', true);

        // Make AJAX request
        $.ajax({
            url: wpQueueDemo.ajax_url,
            type: 'POST',
            data: {
                action: 'wp_queue_demo_run',
                job_type: jobType,
                nonce: wpQueueDemo.nonce
            },
            success: function (response) {
                if (response.success) {
                    const jobId = response.data.job_id;

                    // Track this job
                    activeJobs.set(jobType, {
                        id: jobId,
                        startTime: Date.now()
                    });

                    // Start monitoring this job
                    monitorJobStatus(jobType, jobId);

                    updateStatus(statusContainer, 'queued', 'Queued');
                    showNotice('Job dispatched successfully!', 'success');

                    // Pulse effect on card
                    $card.addClass('job-dispatched');
                    setTimeout(() => $card.removeClass('job-dispatched'), 1000);
                } else {
                    updateStatus(statusContainer, 'failed', 'Failed');
                    showNotice('Failed to dispatch job: ' + (response.data || 'Unknown error'), 'error');
                    $card.removeClass('job-running');
                }
            },
            error: function (xhr, status, error) {
                updateStatus(statusContainer, 'failed', 'Failed');
                showNotice('AJAX Error: ' + error, 'error');
                $card.removeClass('job-running');
            },
            complete: function () {
                // Re-enable button with smooth transition
                button.removeClass('loading')
                    .prop('disabled', false)
                    .text(originalText);
            }
        });
    }

    function monitorJobStatus(jobType, jobId) {
        const statusContainer = $(`#status-${jobType}`);
        const $card = statusContainer.closest('.wp-queue-demo-card');
        const isCron = $card.data('is-cron') === 1 || $card.data('is-cron') === '1';

        if (!jobId) {
            return;
        }

        const checkStatus = function () {
            $.ajax({
                url: wpQueueDemo.ajax_url,
                type: 'POST',
                data: {
                    action: 'wp_queue_demo_status',
                    job_id: jobId,
                    nonce: wpQueueDemo.nonce
                },
                success: function (response) {
                    if (response.success) {
                        const status = response.data.status;
                        let statusText = status;

                        // Calculate elapsed time
                        const jobData = activeJobs.get(jobType);
                        let elapsedText = '';
                        if (jobData) {
                            const elapsed = Math.round((Date.now() - jobData.startTime) / 1000);
                            elapsedText = ` (${elapsed}s)`;
                        }

                        switch (status) {
                            case 'queued':
                                statusText = 'Queued' + elapsedText;
                                break;
                            case 'running':
                                statusText = 'Running...' + elapsedText;
                                break;
                            case 'completed':
                                statusText = 'Completed';
                                $card.removeClass('job-running').addClass('job-completed');
                                setTimeout(() => $card.removeClass('job-completed'), 2000);
                                activeJobs.delete(jobType);

                                // For cron jobs, refresh status after completion
                                if (isCron) {
                                    setTimeout(refreshCronStatus, 1000);
                                }
                                break;
                            case 'failed':
                                statusText = 'Failed';
                                $card.removeClass('job-running').addClass('job-failed');
                                setTimeout(() => $card.removeClass('job-failed'), 2000);
                                activeJobs.delete(jobType);
                                break;
                            default:
                                statusText = 'Unknown';
                        }

                        updateStatus(statusContainer, status, statusText);

                        // If still processing, check again in 2 seconds
                        if (status === 'queued' || status === 'running') {
                            setTimeout(checkStatus, 2000);
                        }
                    }
                }
            });
        };

        // Start checking status
        setTimeout(checkStatus, 1000);
    }

    /**
     * Schedule a cron job
     */
    function scheduleJob(jobType, button) {
        const $card = button.closest('.wp-queue-demo-card');
        const statusContainer = $(`#status-${jobType}`);

        button.prop('disabled', true).addClass('loading').text('Scheduling...');

        $.ajax({
            url: wpQueueDemo.ajax_url,
            type: 'POST',
            data: {
                action: 'wp_queue_demo_schedule',
                job_type: jobType,
                nonce: wpQueueDemo.nonce
            },
            success: function (response) {
                if (response.success) {
                    showNotice('Job scheduled successfully!', 'success');

                    // Update UI
                    updateCronStatus(jobType, {
                        scheduled: true,
                        next_run_formatted: response.data.next_run_formatted
                    });

                    $card.addClass('job-scheduled');
                    setTimeout(() => $card.removeClass('job-scheduled'), 1000);
                } else {
                    showNotice('Failed to schedule: ' + (response.data || 'Unknown error'), 'error');
                }
            },
            error: function (xhr, status, error) {
                showNotice('AJAX Error: ' + error, 'error');
            },
            complete: function () {
                button.prop('disabled', false).removeClass('loading').text('Schedule');
            }
        });
    }

    /**
     * Unschedule a cron job
     */
    function unscheduleJob(jobType, button) {
        const $card = button.closest('.wp-queue-demo-card');
        const statusContainer = $(`#status-${jobType}`);

        button.prop('disabled', true).addClass('loading').text('Removing...');

        $.ajax({
            url: wpQueueDemo.ajax_url,
            type: 'POST',
            data: {
                action: 'wp_queue_demo_unschedule',
                job_type: jobType,
                nonce: wpQueueDemo.nonce
            },
            success: function (response) {
                if (response.success) {
                    showNotice('Job unscheduled successfully!', 'success');

                    // Update UI
                    updateCronStatus(jobType, {
                        scheduled: false,
                        next_run_formatted: null
                    });

                    $card.addClass('job-unscheduled');
                    setTimeout(() => $card.removeClass('job-unscheduled'), 1000);
                } else {
                    showNotice('Failed to unschedule: ' + (response.data || 'Unknown error'), 'error');
                }
            },
            error: function (xhr, status, error) {
                showNotice('AJAX Error: ' + error, 'error');
            },
            complete: function () {
                button.prop('disabled', false).removeClass('loading').text('Unschedule');
            }
        });
    }

    /**
     * Refresh cron status for all cron jobs
     */
    function refreshCronStatus() {
        $.ajax({
            url: wpQueueDemo.ajax_url,
            type: 'POST',
            data: {
                action: 'wp_queue_demo_cron_status',
                nonce: wpQueueDemo.nonce
            },
            success: function (response) {
                if (response.success) {
                    Object.keys(response.data).forEach(function (jobType) {
                        updateCronStatus(jobType, response.data[jobType]);
                    });
                }
            }
        });
    }

    /**
     * Update cron status UI for a specific job
     */
    function updateCronStatus(jobType, status) {
        const $card = $(`.wp-queue-demo-card[data-job-type="${jobType}"]`);
        if (!$card.length) return;

        const statusContainer = $(`#status-${jobType}`);
        const $scheduleBtn = $card.find('[data-action="schedule"]');
        const $unscheduleBtn = $card.find('[data-action="unschedule"]');

        if (status.scheduled) {
            const nextRun = status.next_run_formatted
                ? status.next_run_formatted.split(' ')[1] // Get time part
                : '';

            statusContainer.html(`
                <span class="status-indicator scheduled">
                    Scheduled
                    ${nextRun ? `<span class="next-run">Next: ${nextRun}</span>` : ''}
                </span>
            `);

            $scheduleBtn.addClass('hidden');
            $unscheduleBtn.removeClass('hidden');
        } else {
            statusContainer.html(`
                <span class="status-indicator idle">Not Scheduled</span>
            `);

            $scheduleBtn.removeClass('hidden');
            $unscheduleBtn.addClass('hidden');
        }
    }

    function updateStatus(container, status, statusText, animate = false) {
        const template = $('#status-template').html();
        const html = template
            .replace('<%= status %>', status)
            .replace('<%= statusText %>', statusText);

        if (animate) {
            container.fadeOut(150, function () {
                $(this).html(html).fadeIn(150);
            });
        } else {
            container.html(html);
        }
    }

    function refreshLogs() {
        return $.ajax({
            url: wpQueueDemo.ajax_url,
            type: 'POST',
            data: {
                action: 'wp_queue_demo_logs',
                nonce: wpQueueDemo.nonce
            },
            success: function (response) {
                if (response.success && response.data.logs) {
                    const logs = response.data.logs;
                    const logsContainer = $('#demo-logs');
                    const currentContent = logsContainer.text();

                    if (logs.length > 0) {
                        const newContent = logs.join('\n');

                        // Only update if content changed
                        if (newContent !== currentContent) {
                            logsContainer.addClass('log-updating');
                            setTimeout(() => {
                                logsContainer.text(newContent);
                                logsContainer.removeClass('log-updating');
                            }, 150);
                        }
                    } else {
                        const currentTime = new Date().toLocaleTimeString('ru-RU');
                        logsContainer.text(`[${currentTime}] Нет активности. Запустите задачи для просмотра логов.`);
                    }

                    // Scroll to bottom smoothly
                    const container = logsContainer.parent()[0];
                    container.scrollTo({
                        top: container.scrollHeight,
                        behavior: 'smooth'
                    });
                }
            },
            error: function () {
                console.log('Failed to fetch logs');
            }
        });
    }

    function showNotice(message, type = 'info') {
        // Remove existing notices with animation
        $('.wp-queue-demo-temp-notice').fadeOut(200, function () {
            $(this).remove();
        });

        const noticeClass = type === 'success' ? 'notice-success' :
            type === 'error' ? 'notice-error' : 'notice-info';

        const icon = type === 'success' ? '✓' : type === 'error' ? '✗' : 'ℹ';

        const notice = $(`
            <div class="notice ${noticeClass} is-dismissible wp-queue-demo-temp-notice" style="opacity: 0; transform: translateY(-10px);">
                <p><strong>${icon}</strong> ${message}</p>
                <button type="button" class="notice-dismiss">
                    <span class="screen-reader-text">Dismiss this notice.</span>
                </button>
            </div>
        `);

        $('.wrap > h1').after(notice);

        // Animate in
        setTimeout(() => {
            notice.css({
                transition: 'all 0.3s ease-out',
                opacity: 1,
                transform: 'translateY(0)'
            });
        }, 10);

        // Auto-dismiss after 5 seconds
        setTimeout(function () {
            notice.css({
                opacity: 0,
                transform: 'translateY(-10px)'
            });
            setTimeout(() => notice.remove(), 300);
        }, 5000);

        // Handle dismiss click
        notice.on('click', '.notice-dismiss', function () {
            notice.css({
                opacity: 0,
                transform: 'translateY(-10px)'
            });
            setTimeout(() => notice.remove(), 300);
        });
    }

    // Initialize demo logs on page load
    $(document).ready(function () {
        const logs = $('#demo-logs');
        const currentTime = new Date().toLocaleTimeString('ru-RU');

        logs.text(`[${currentTime}] WP-Queue Demo Dashboard инициализирован
[${currentTime}] Готов к обработке задач...
[${currentTime}] Нажмите "Run Job" для запуска примеров`);

        // Fetch real logs after a short delay
        setTimeout(refreshLogs, 1000);
    });

})(jQuery);

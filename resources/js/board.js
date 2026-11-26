import Sortable from 'sortablejs';

const board = document.getElementById('board');

// Chhoto message box (sobuj = success, lal = error)
function toast(message, type = 'error') {
    const box = document.createElement('div');

    const colors = type === 'success'
        ? 'bg-emerald-50 text-emerald-800 ring-emerald-200 dark:bg-emerald-900 dark:text-emerald-100 dark:ring-emerald-700'
        : 'bg-rose-50 text-rose-800 ring-rose-200 dark:bg-rose-900 dark:text-rose-100 dark:ring-rose-700';

    box.className = `fixed right-4 top-4 z-50 max-w-sm rounded-xl px-4 py-3 text-sm font-medium shadow-lg ring-1 ${colors}`;
    box.textContent = message;

    document.body.appendChild(box);
    setTimeout(() => box.remove(), 4000);
}

// Prottek column er card shonkha ar "No tasks" lekha update kore
function updateCounts() {
    document.querySelectorAll('.board-list').forEach((list) => {
        const status = list.dataset.status;
        const count = list.querySelectorAll('.board-card').length;

        const badge = document.querySelector(`[data-count="${status}"]`);
        if (badge) {
            badge.textContent = count;
        }

        const empty = list.querySelector('.board-empty');
        if (empty) {
            empty.classList.toggle('hidden', count > 0);
        }
    });
}

if (board) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    document.querySelectorAll('.board-list').forEach((list) => {
        new Sortable(list, {
            group: 'tasks',
            sort: false,
            animation: 150,
            delay: 150,
            delayOnTouchOnly: true,
            draggable: '.board-card[data-locked="0"]',
            ghostClass: 'opacity-40',

            onEnd: async (evt) => {
                const fromStatus = evt.from.dataset.status;
                const toStatus = evt.to.dataset.status;

                if (fromStatus === toStatus) {
                    return;
                }

                // Card ke ager jaygay fireye dey
                const revert = () => {
                    evt.from.insertBefore(evt.item, evt.from.children[evt.oldIndex] || null);
                    updateCounts();
                };

                if (toStatus === 'review') {
                    revert();
                    toast('To move a task to Review, open it and submit your work with a short note.');
                    return;
                }

                if (toStatus === 'done') {
                    revert();
                    toast('Only the Department Head can approve a task as Done, after reviewing the submission.');
                    return;
                }

                const url = board.dataset.moveUrl.replace('__ID__', evt.item.dataset.id);

                try {
                    const response = await fetch(url, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ status: toStatus }),
                    });

                    const data = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        revert();
                        toast(data.message || 'Could not move the task.');
                        return;
                    }

                    updateCounts();
                    toast(data.message || 'Task moved.', 'success');
                } catch (error) {
                    revert();
                    toast('Network error. The task was not moved.');
                }
            },
        });
    });

    updateCounts();
}
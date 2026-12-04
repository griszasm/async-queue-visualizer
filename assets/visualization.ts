import type { EventState, Snapshot, TaskStatus } from './api';

const labels: Record<TaskStatus, string> = {
  idle: 'Oczekuje', publishing: 'Publikowanie', queued: 'W kolejce', processing: 'Przetwarzanie', retrying: 'Ponawianie', completed: 'Zakończono', failed: 'Błąd przetwarzania', publish_failed: 'Błąd publikacji',
};

export class Visualization {
  private grid = document.querySelector<HTMLElement>('#task-grid')!;
  private cells = new Map<string, HTMLButtonElement>();

  constructor(private publish: (id: string) => void) {
    for (let index = 1; index <= 150; index++) {
      const id = `task-${index}`;
      const cell = document.createElement('button');
      cell.className = 'task idle';
      cell.type = 'button';
      cell.setAttribute('aria-label', `${id}: Oczekuje`);
      cell.title = `${id} · Oczekuje`;
      cell.addEventListener('click', () => this.publish(id));
      this.grid.append(cell);
      this.cells.set(id, cell);
    }
  }

  render(snapshot: Snapshot): void {
    const active = new Set(snapshot.tasks.map(task => task.id));
    for (const [id, cell] of this.cells) {
      const task = snapshot.tasks.find(item => item.id === id);
      const status: TaskStatus = task?.status ?? 'idle';
      cell.className = `task ${status}`;
      const title = `${id} · ${labels[status]}${task?.attempts ? ` · próba ${task.attempts}` : ''}${task?.lastError ? ` · ${task.lastError}` : ''}`;
      cell.title = title;
      cell.setAttribute('aria-label', title);
      cell.disabled = active.has(id);
    }
    this.count('queued-count', snapshot.counts.queued ?? 0);
    this.count('processing-count', (snapshot.counts.processing ?? 0) + (snapshot.counts.retrying ?? 0));
    this.count('completed-count', snapshot.counts.completed ?? 0);
    this.count('failed-count', (snapshot.counts.failed ?? 0) + (snapshot.counts.publish_failed ?? 0));
    this.count('retry-count', snapshot.tasks.reduce((sum, task) => sum + (task.status === 'retrying' ? task.attempts : Math.max(0, task.attempts - 1)), 0));
    this.renderPanels(snapshot);
    this.renderEvents(snapshot.events);
  }

  private count(id: string, count: number): void { document.getElementById(id)!.textContent = String(count); }

  private renderPanels(snapshot: Snapshot): void {
    const queued = snapshot.tasks.filter(task => ['queued', 'publishing', 'retrying'].includes(task.status));
    const processing = snapshot.tasks.filter(task => task.status === 'processing');
    const results = snapshot.tasks.filter(task => ['completed', 'failed', 'publish_failed'].includes(task.status)).slice(-8).reverse();
    document.querySelector('#queue-list')!.textContent = queued.length ? queued.map(t => `${t.id} · ${labels[t.status]}`).join('\n') : 'Brak oczekujących wiadomości';
    document.querySelector('#worker-list')!.textContent = processing.length ? processing.map(t => `${t.id} · próba ${t.attempts}`).join('\n') : 'Brak aktualnie raportowanych zadań';
    document.querySelector('#results-list')!.textContent = results.length ? results.map(t => `${t.id} · ${labels[t.status]}`).join('\n') : 'Brak rezultatów';
    document.querySelector('#queue-stage')!.classList.toggle('active', queued.length > 0);
    document.querySelector('#worker-stage')!.classList.toggle('active', processing.length > 0);
    document.querySelector('#results-stage')!.classList.toggle('active', results.some(t => t.status === 'completed'));
    document.querySelector('#retry-stage')!.classList.toggle('active', snapshot.tasks.some(t => t.status === 'retrying'));
  }

  private renderEvents(events: EventState[]): void {
    const list = document.querySelector<HTMLOListElement>('#event-log')!;
    list.replaceChildren(...events.map(event => {
      const item = document.createElement('li');
      const time = new Date(event.at).toLocaleTimeString();
      item.textContent = `${time} · ${event.taskId} — ${event.message}`;
      item.dataset.type = event.type;
      return item;
    }));
  }
}

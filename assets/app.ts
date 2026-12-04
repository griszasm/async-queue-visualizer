import { createRound, fetchState, publishTask } from './api';
import { Visualization } from './visualization';

const root = document.querySelector<HTMLElement>('#app')!;
let roundId = root.dataset.roundId!;
let controller: AbortController | null = null;
let polling = false;
let stopped = false;
const status = document.querySelector<HTMLElement>('#connection-status')!;
const viz = new Visualization(async (taskId) => {
  try { await publishTask(roundId, taskId); void poll(); }
  catch (error) { status.textContent = `Błąd żądania: ${error instanceof Error ? error.message : 'nieznany błąd'}`; }
});

async function poll(): Promise<void> {
  if (polling || stopped) return;
  polling = true;
  controller = new AbortController();
  try {
    viz.render(await fetchState(roundId, controller.signal));
    status.textContent = 'Połączono · aktualizacja co 700 ms';
  } catch (error) {
    if (!(error instanceof DOMException && error.name === 'AbortError')) status.textContent = `Brak aktualizacji: ${error instanceof Error ? error.message : 'błąd połączenia'}`;
  } finally {
    polling = false;
    controller = null;
    if (!stopped) window.setTimeout(() => void poll(), 700);
  }
}

document.querySelector<HTMLButtonElement>('#publish-all')!.addEventListener('click', async () => {
  for (let index = 1; index <= 150; index++) {
    try { await publishTask(roundId, `task-${index}`); }
    catch (error) { status.textContent = `Publikacja przerwana: ${error instanceof Error ? error.message : 'błąd'}`; break; }
  }
  void poll();
});

document.querySelector<HTMLButtonElement>('#reset-round')!.addEventListener('click', async () => {
  try {
    controller?.abort();
    const result = await createRound();
    roundId = result.roundId;
    root.dataset.roundId = roundId;
    document.querySelector('#round-id')!.textContent = roundId;
    viz.render({ tasks: [], counts: {}, events: [] });
    status.textContent = 'Nowa runda. Wiadomości poprzedniej rundy nadal są obsługiwane.';
    void poll();
  } catch (error) { status.textContent = `Nie udało się rozpocząć rundy: ${error instanceof Error ? error.message : 'błąd'}`; }
});

window.addEventListener('beforeunload', () => { stopped = true; controller?.abort(); });
document.querySelector('#round-id')!.textContent = roundId;
void poll();

export type TaskStatus = 'idle' | 'publishing' | 'queued' | 'processing' | 'retrying' | 'completed' | 'failed' | 'publish_failed';
export interface TaskState { id: string; roundId: string; status: TaskStatus; attempts: number; updatedAt: string; lastError: string | null }
export interface EventState { taskId: string; roundId: string; type: string; message: string; at: string }
export interface Snapshot { tasks: TaskState[]; counts: Record<string, number>; events: EventState[] }

async function request<T>(url: string, init?: RequestInit): Promise<T> {
  const response = await fetch(url, { ...init, headers: { 'Content-Type': 'application/json', ...init?.headers } });
  if (!response.ok) throw new Error(`HTTP ${response.status}: ${await response.text()}`);
  return response.json() as Promise<T>;
}

export const fetchState = (roundId: string, signal: AbortSignal): Promise<Snapshot> => request(`/api/state/${encodeURIComponent(roundId)}`, { signal });
export const publishTask = (roundId: string, taskId: string): Promise<{task: TaskState}> => request('/api/tasks', { method: 'POST', body: JSON.stringify({ roundId, taskId }) });
export const createRound = (): Promise<{roundId: string}> => request('/api/round', { method: 'POST' });

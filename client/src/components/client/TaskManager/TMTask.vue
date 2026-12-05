<template>
  <div class="task-dialog">
    <TMTaskSkeleton v-if="!task?.isHydrated" />
    <q-card v-else class="task">
      <q-card-section class="task__header">
        <TMTaskTitle
          ref="taskTitleRef"
          v-model:title="title"
          @saved="handleUpdateTitle"
        />
        <q-btn @click="closeTask" class="task__close" icon="close" size="md" flat rounded dense/>
      </q-card-section>

      <q-separator/>

      <div class="row">
        <div class="col-9">
          <q-card-section class="task__body">
            <TMTaskContent
              ref="taskContentRef"
              v-model:content="content"
              @updated="handleUpdateContent"
            />
          </q-card-section>

          <q-card-section>
            <TMTaskAttachments
              ref="taskAttachmentsRef"
              :task-id="task.id"
            />
          </q-card-section>

          <q-card-section v-if="reminder">
            <TMReminder
              :reminder="reminder"
              :task-id="task.id"
            />
          </q-card-section>

          <template v-if="checklists.length">
            <q-card-section
              v-for="checklist in checklists"
              :key="checklist.id"
            >
              <TMChecklist
                :checklist="checklist"
                :task="task"
              />
            </q-card-section>
          </template>

          <q-card-section v-if="progresses?.length">
            <TMTaskProgress
              :progress="progresses"
              :task="task"
            />
          </q-card-section>

          <q-card-section v-if="hasRelatedTasks">
            <TMTaskRelatedTasks :task="task" />
          </q-card-section>

          <q-card-section>
            <q-tabs
              v-model="footerTabs"
              class="text-grey"
              :breakpoint="0"
              active-color="primary"
              indicator-color="primary"
              align="left"
              narrow-indicator
              dense
            >
              <q-tab name="comments" label="Comments" />
              <q-tab name="history" label="History" />
            </q-tabs>

            <q-separator />

            <q-tab-panels v-model="footerTabs" animated>
              <q-tab-panel name="comments">
                <TMTaskComments
                  :task-id="task.id"
                />
              </q-tab-panel>

              <q-tab-panel name="history">
                <TMTaskUseCaseLogs
                  :task-id="task.id"
                />
              </q-tab-panel>
            </q-tab-panels>
          </q-card-section>
        </div>
        <div class="col-3">
          <q-card-section class="column q-gutter-sm">
            <TMChecklistAddButton
              :task-id="task.id"
            />
            <TMSubtaskAddButton
              :task-id="task.id"
            />
            <TMProgressAddButton
              :task-id="task.id"
              :is-progress-available="isProgressAvailable"
            />
            <TMReminderAddButton
              :task-id="task.id"
              :is-reminder-available="isReminderAvailable"
            />
            <q-btn
              icon="attach_file"
              label="Вложение"
              color="secondary"
              dense
              unelevated
              @click="taskAttachmentsRef?.openFilePicker()"
            />
            <q-separator class="q-my-xs" />
            <q-btn
              icon="delete"
              label="Удалить"
              color="negative"
              dense
              unelevated
              @click="confirmDeleteTask"
            />
          </q-card-section>
        </div>
      </div>
    </q-card>
  </div>
</template>

<script lang="ts" setup>
import { computed, provide, ref, watch } from 'vue'
import { Dialog } from 'quasar'
import { useTaskStore } from 'src/stores/modules/taskStore'
import TMChecklist from 'src/components/client/TaskManager/TMChecklist.vue'
import TMTaskProgress from 'src/components/client/TaskManager/TMTaskProgress.vue'
import TMReminder from 'src/components/client/TaskManager/TMReminder.vue'
import TMTaskComments from 'src/components/client/TaskManager/TMTaskComments.vue'
import TMTaskUseCaseLogs from 'src/components/client/TaskManager/TMTaskUseCaseLogs.vue'
import TMChecklistAddButton from 'src/components/client/TaskManager/TMChecklistAddButton.vue'
import TMSubtaskAddButton from 'src/components/client/TaskManager/TMSubtaskAddButton.vue'
import TMProgressAddButton from 'src/components/client/TaskManager/TMProgressAddButton.vue'
import TMReminderAddButton from 'src/components/client/TaskManager/TMReminderAddButton.vue'
import TMTaskContent from 'src/components/client/TaskManager/TMTaskContent.vue'
import TMTaskTitle from 'src/components/client/TaskManager/TMTaskTitle.vue'
import TMTaskSkeleton from 'src/components/client/TaskManager/TMTaskSkeleton.vue'
import TMTaskAttachments from 'src/components/client/TaskManager/TMTaskAttachments.vue'
import TMTaskRelatedTasks from 'src/components/client/TaskManager/TMTaskRelatedTasks.vue'
import { IChecklist, IProgress, IReminderItem, ITask } from 'src/types/TaskManager/task'

interface ITaskPartsRef {
  onSaveSuccess: () => void
  onSaveError: () => void
}

const taskStore = useTaskStore()

const props = defineProps<{ taskId: string }>()
const emit = defineEmits<{
  (e: 'closed'): void
}>()

const task = computed<ITask | undefined>(() => taskStore.tasks.byId[props.taskId])

const content = ref<string>('')
const title = ref<string>('')
const footerTabs = ref('comments')

const checklists = computed<IChecklist[]>(() =>
  task.value?.checklistsIds?.map(id => taskStore.checklists?.byId[id]) || []
)
const progresses = computed<IProgress[] | undefined>(() =>
  task.value?.progressIds?.map(id => taskStore.progress.byId[id])
)
const reminder = computed<IReminderItem | null>(() => {
  if (!task.value) return null
  return Object.values(taskStore.reminder.byId).filter(reminder => reminder.task_id === task.value?.id)[0] || null
})

const isProgressAvailable = computed(() => progresses?.value?.filter(item => item.is_final).length === 0)
const isReminderAvailable = computed(() => !reminder.value)
const hasRelatedTasks = computed(() => {
  if (!task.value) return false

  const hasParent = Boolean(task.value.parent_id && taskStore.tasks.byId[task.value.parent_id])
  const hasSubtasks = (task.value.subtasksIds || []).some(id => Boolean(taskStore.tasks.byId[id]))

  return hasParent || hasSubtasks
})

const taskTitleRef = ref<ITaskPartsRef | null>(null)
const taskContentRef = ref<ITaskPartsRef | null>(null)
const taskAttachmentsRef = ref<{ openFilePicker: () => void } | null>(null)
const activeChecklistFormId = ref<string | null>(null)

provide('activeFormId', activeChecklistFormId)

async function loadTask() {
  const requestedTaskId = props.taskId

  if (!task.value?.isHydrated) {
    await taskStore.getTask(requestedTaskId)
  }

  // Task id may have changed while the request was in flight
  if (props.taskId !== requestedTaskId) return

  if (!task.value) {
    emit('closed')
    return
  }

  title.value = task.value.title || ''
  content.value = task.value.content || ''
}

async function handleUpdateTitle(newTitle: string) {
  const current = task.value
  if (!current) return

  const saved = await taskStore.updateTask(current.id, {
    title: newTitle
  })

  if (props.taskId !== current.id) return

  if (saved) {
    taskTitleRef.value?.onSaveSuccess()
  } else {
    title.value = task.value?.title || ''
    taskTitleRef.value?.onSaveError()
  }
}

async function handleUpdateContent(newContent: string) {
  const current = task.value
  if (!current) return

  const saved = await taskStore.updateTask(current.id, {
    content: newContent
  })

  if (props.taskId !== current.id) return

  if (saved) {
    taskContentRef.value?.onSaveSuccess()
  } else {
    content.value = task.value?.content || ''
    taskContentRef.value?.onSaveError()
  }
}

function confirmDeleteTask() {
  const current = task.value
  if (!current) return

  const taskId = current.id
  const taskTitle = current.title

  Dialog.create({
    title: 'Удалить задачу?',
    message: `Задача «${taskTitle}» будет удалена.`,
    cancel: { label: 'Отмена', flat: true },
    ok: { label: 'Удалить', color: 'negative' },
    persistent: true
  }).onOk(() => {
    void deleteCurrentTask(taskId)
  })
}

async function deleteCurrentTask(taskId: string) {
  await taskStore.deleteTask(taskId)

  if (!taskStore.tasks.byId[taskId]) {
    emit('closed')
  }
}

// Only one form should be opened
const setActiveChecklistForm = (id: string | null) => {
  activeChecklistFormId.value = id
}
provide('setActiveChecklistForm', setActiveChecklistForm)

const closeTask = () => {
  emit('closed')
}

watch(() => props.taskId, () => {
  title.value = ''
  content.value = ''
  footerTabs.value = 'comments'
  void loadTask()
}, { immediate: true })
</script>

<style lang="scss" scoped>
.task-dialog {
  max-width: 80vw;
}

.task {
  width: 768px;
  max-width: 80vw;

  &__header {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
}
</style>

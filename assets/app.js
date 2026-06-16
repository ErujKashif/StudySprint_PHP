let time = 1500;   // 25 minutes
let timer = null;

function startTimer() {
    if (timer !== null) return;
    timer = setInterval(() => {
        if (time <= 0) {
            clearInterval(timer);
            timer = null;
            alert('✅ Pomodoro completed! Great focus!');
            time = 1500;
            updateDisplay();
            return;
        }
        time--;
        updateDisplay();
    }, 1000);
}

function resetTimer() {
    if (timer !== null) {
        clearInterval(timer);
        timer = null;
    }
    time = 1500;
    updateDisplay();
}

function updateDisplay() {
    let minutes = Math.floor(time / 60);
    let seconds = time % 60;
    seconds = seconds < 10 ? '0' + seconds : seconds;
    const timerElem = document.getElementById('timerDisplay');
    if (timerElem) timerElem.innerText = `${minutes}:${seconds}`;
}
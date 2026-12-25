const careerAssessmentSources = Array.from(document.querySelectorAll('[data-career-assessment-source]'));
const careerAssessmentUpload = document.querySelector('[data-career-assessment-upload]');
const careerAssessmentFile = careerAssessmentUpload?.querySelector('input[type="file"]');

const updateCareerAssessmentSource = () => {
    if (!(careerAssessmentUpload instanceof HTMLElement) || !(careerAssessmentFile instanceof HTMLInputElement)) return;

    const uploadSelected = careerAssessmentSources.some(
        (source) => source instanceof HTMLInputElement && source.checked && source.value === 'upload',
    );
    careerAssessmentUpload.hidden = !uploadSelected;
    careerAssessmentFile.required = uploadSelected;
};

careerAssessmentSources.forEach((source) => source.addEventListener('change', updateCareerAssessmentSource));
updateCareerAssessmentSource();

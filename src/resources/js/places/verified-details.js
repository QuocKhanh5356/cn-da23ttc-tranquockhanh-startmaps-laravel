import {ratingStars} from '../shared/rating-stars.js';

export function renderDetailRating(place) {
    renderPlaceRating(document.getElementById('detail-rating'), place);
}

export function renderPlaceRating(target, place) {
    const rating = displayedRating(place);
    target.replaceChildren();
    if (!rating) { target.textContent = 'Chưa có bài đánh giá'; return; }
    const score = document.createElement('span'); score.textContent = rating.score.toLocaleString('vi-VN', {minimumFractionDigits: 1, maximumFractionDigits: 1});
    target.append(score, ratingStars(rating.score));
    if (Number.isSafeInteger(rating.count) && rating.count >= 0) {
        const count = document.createElement('span'); count.textContent = `(${rating.count.toLocaleString('vi-VN')})`;
        count.setAttribute('aria-label', `${rating.count} đánh giá`); target.append(count);
    }
}

export function renderCompactPlaceRating(target, place) {
    const rating = displayedRating(place);
    target.replaceChildren();
    if (!rating) {
        target.textContent = 'Chưa có bài đánh giá';
        return;
    }
    const score = document.createElement('span');
    score.className = 'cp-rating-score';
    score.textContent = rating.score.toLocaleString('vi-VN', {minimumFractionDigits: 1, maximumFractionDigits: 1});
    const star = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    star.setAttribute('viewBox', '0 0 24 24');
    star.setAttribute('aria-hidden', 'true');
    star.setAttribute('class', 'cp-result-star');
    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    path.setAttribute('d', 'M12 2.6c.4 0 .8.2 1 .6l2.5 5c.1.3.4.5.7.5l5.5.8c.9.1 1.2 1.2.6 1.8l-4 3.9c-.2.2-.3.5-.3.8l.9 5.5c.2.9-.8 1.5-1.5 1.1l-4.9-2.6a1.1 1.1 0 0 0-1 0L6.6 22.6c-.8.4-1.7-.3-1.5-1.1l.9-5.5c.1-.3 0-.6-.3-.8l-4-3.9c-.6-.6-.3-1.7.6-1.8l5.5-.8c.3 0 .6-.2.7-.5l2.5-5c.2-.4.6-.6 1-.6Z');
    star.append(path);
    target.append(score, star);
    if (Number.isSafeInteger(rating.count) && rating.count >= 0) {
        const count = document.createElement('span');
        count.textContent = `(${rating.count.toLocaleString('vi-VN')})`;
        count.setAttribute('aria-label', `${rating.count} đánh giá`);
        target.append(count);
    }
}

// Ưu tiên đánh giá trên StartMap. Chỉ dùng điểm bên ngoài khi có nguồn và cùng thang 5.
function displayedRating(place) {
    const summary = place.review_summary;
    if (summary?.count > 0 && Number.isFinite(summary.average)) {
        return {score: summary.average, count: summary.count};
    }

    const rating = place.verified_details?.external_rating;
    if (rating?.scale === 5 && Number.isFinite(rating.score)
        && rating.score >= 0 && rating.score <= 5 && typeof rating.source_name === 'string') {
        return rating;
    }
    return null;
}

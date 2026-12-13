import Reveal from './Reveal.jsx';
import TrainingDemo from './TrainingDemo.jsx';
import PostDemo from './PostDemo.jsx';
import DashboardDemo from './DashboardDemo.jsx';
import './LiveDemos.css';

export default function LiveDemos() {
  return (
    <section className="band showc" id="live">
      <div className="wrap">
        <Reveal className="head">
          <span className="tag">See it in action</span>
          <h2>Don&apos;t take our word for it. <span className="s">Watch it work.</span></h2>
          <p>The flows your team will use every day, shown with sample data.</p>
        </Reveal>
        <div className="demos">
          <TrainingDemo delay={0} />
          <PostDemo delay={0.09} />
          <DashboardDemo delay={0.18} />
        </div>
      </div>
    </section>
  );
}
